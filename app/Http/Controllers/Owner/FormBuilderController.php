<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveCustomFormRequest;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormBuilderController extends Controller
{
    use HandlesOwnerContext;

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->orderBy('name')->get();
        $forms = $owner->customForms()->with('turf')->latest('id')->get();

        $activeForm = $request->filled('form_id')
            ? $forms->firstWhere('id', (int) $request->form_id)
            : $forms->first();

        if (! $activeForm) {
            $activeForm = CustomForm::create([
                'owner_id' => $owner->id,
                'turf_id' => $turfs->first()?->id,
                'name' => 'Default Booking Checkout Form',
                'slug' => $this->generateUniqueSlug(CustomForm::class, 'default-booking-checkout-form', $owner->id),
                'fields' => self::defaultFields(),
                'is_active' => true,
            ]);
            $forms = $owner->customForms()->with('turf')->latest('id')->get();
        }

        return view('owner.forms.builder', compact('owner', 'turfs', 'forms', 'activeForm'));
    }

    public function store(SaveCustomFormRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();
        $fields = $this->parseFieldsJson($validated['fields_json']);

        $form = CustomForm::create([
            'owner_id' => $owner->id,
            'turf_id' => $validated['turf_id'] ?? null,
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug(CustomForm::class, $validated['name'], $owner->id),
            'fields' => $fields,
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity_log('form.created', "Created custom form {$form->name}", $form);

        return redirect()->route('owner.forms.index', ['form_id' => $form->id])
            ->with('success', "Booking form '{$form->name}' saved with " . count($fields) . ' fields.');
    }

    public function update(SaveCustomFormRequest $request, CustomForm $customForm): RedirectResponse
    {
        $this->authorizeOwnerRecord($customForm);
        $validated = $request->validated();
        $fields = $this->parseFieldsJson($validated['fields_json']);

        $customForm->update([
            'turf_id' => $validated['turf_id'] ?? null,
            'name' => $validated['name'],
            'fields' => $fields,
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity_log('form.updated', "Updated custom form {$customForm->name}", $customForm);

        return redirect()->route('owner.forms.index', ['form_id' => $customForm->id])
            ->with('success', "Saved '{$customForm->name}' (" . count($fields) . ' custom fields).');
    }

    public function destroy(CustomForm $customForm): RedirectResponse
    {
        $this->authorizeOwnerRecord($customForm);
        $name = $customForm->name;
        $customForm->delete();

        activity_log('form.deleted', "Deleted custom form {$name}", $customForm);

        return redirect()->route('owner.forms.index')->with('success', "Form '{$name}' deleted.");
    }

    public function submissions(Request $request): View
    {
        $owner = $this->owner();
        $forms = $owner->customForms()->orderBy('name')->get();
        $turfs = $owner->turfs()->orderBy('name')->get();

        $query = FormSubmission::where('owner_id', $owner->id)
            ->with(['customForm', 'turf'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('submitter_name', 'like', "%{$search}%")
                    ->orWhere('submitter_email', 'like', "%{$search}%")
                    ->orWhere('submitter_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('form_id') && $request->form_id !== 'all') {
            $query->where('custom_form_id', $request->form_id);
        }

        $submissions = $query->paginate(15)->withQueryString();

        return view('owner.forms.submissions', compact('owner', 'forms', 'turfs', 'submissions'));
    }

    public function storeSubmission(Request $request, CustomForm $customForm): RedirectResponse
    {
        $this->authorizeOwnerRecord($customForm);

        $validated = $request->validate([
            'submitter_name' => ['required', 'string', 'max:255'],
            'submitter_email' => ['nullable', 'email', 'max:255'],
            'submitter_phone' => ['nullable', 'string', 'max:30'],
            'payload' => ['nullable', 'array'],
        ]);

        $submission = FormSubmission::create([
            'owner_id' => $customForm->owner_id,
            'custom_form_id' => $customForm->id,
            'turf_id' => $customForm->turf_id,
            'submitter_name' => $validated['submitter_name'],
            'submitter_email' => $validated['submitter_email'] ?? null,
            'submitter_phone' => $validated['submitter_phone'] ?? null,
            'payload' => $validated['payload'] ?? [],
            'status' => 'new',
        ]);

        activity_log('form_submission.created', "Logged form submission from {$submission->submitter_name}", $submission);

        return redirect()->route('owner.forms.submissions')
            ->with('success', "Form submission from {$submission->submitter_name} recorded.");
    }

    public function updateSubmissionStatus(Request $request, FormSubmission $submission): RedirectResponse
    {
        $this->authorizeOwnerRecord($submission);

        $validated = $request->validate([
            'status' => ['required', 'in:new,reviewed,archived'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $submission->update($validated);
        activity_log('form_submission.updated', "Marked submission #{$submission->id} as {$validated['status']}", $submission);

        return back()->with('success', 'Submission updated to ' . ucfirst($validated['status']) . '.');
    }

    protected function parseFieldsJson(string $json): array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_map(function (array $field, int $index): array {
            return [
                'id' => (string) ($field['id'] ?? 'field_' . ($index + 1)),
                'type' => (string) ($field['type'] ?? 'text'),
                'label' => trim((string) ($field['label'] ?? 'Field ' . ($index + 1))),
                'placeholder' => (string) ($field['placeholder'] ?? ''),
                'required' => (bool) ($field['required'] ?? false),
                'options' => is_array($field['options'] ?? null) ? array_values($field['options']) : [],
            ];
        }, $decoded, array_keys($decoded)));
    }

    public static function defaultFields(): array
    {
        return [
            ['id' => 'field_1', 'type' => 'players', 'label' => 'Number of Players', 'placeholder' => 'e.g. 12', 'required' => true, 'options' => []],
            ['id' => 'field_2', 'type' => 'text', 'label' => 'Team Name', 'placeholder' => 'e.g. Thunder Hawks', 'required' => false, 'options' => []],
            ['id' => 'field_3', 'type' => 'dropdown', 'label' => 'Equipment / Format', 'placeholder' => 'Choose match kit...', 'required' => false, 'options' => ['Tennis Ball Kit', 'Leather Practice', 'Football + Bibs']],
            ['id' => 'field_4', 'type' => 'textarea', 'label' => 'Special Requirements', 'placeholder' => 'Extra balls, scoreboard, umpire...', 'required' => false, 'options' => []],
        ];
    }
}
