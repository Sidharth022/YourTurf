/* ============================================================================
   YourTurf — AJAX enquiry forms (jQuery + jQuery Validation)
   ----------------------------------------------------------------------------
   Usage:  <form action="..." method="POST" data-ajax-form> ... </form>

   • Client-side rules mirror App\Http\Requests\Frontend\PublicEnquiryRequest,
     so the browser and the server show the same messages.
   • Server 422 errors are mapped back onto the matching fields.
   • Without JavaScript the form still posts normally (server validation +
     redirect), so nothing breaks if a CDN is blocked.
   ============================================================================ */
(function ($) {
  'use strict';

  if (typeof $ !== 'function') return;

  var NAME_RE = /^[\p{L}][\p{L}\s.'\-]*$/u;
  var PHONE_RE = /^\+?[0-9]{7,15}$/;

  var MESSAGES = {
    name: {
      required: 'Please enter your full name.',
      minlength: 'Name must be at least 2 characters.',
      maxlength: 'Name may not be longer than 120 characters.',
      ytName: 'Name can only contain letters, spaces, dots, apostrophes and hyphens.'
    },
    email: {
      required: 'Please enter your email address.',
      email: 'Please enter a valid email address.',
      ytEmail: 'Please enter a valid email address.',
      maxlength: 'Email may not be longer than 160 characters.'
    },
    phone: {
      ytPhone: 'Enter a valid phone number, e.g. +91 98765 43210.'
    },
    topic: {
      required: 'Please choose what your enquiry is about.'
    },
    message: {
      required: 'Please write your message.',
      minlength: 'Message must be at least 10 characters.',
      maxlength: 'Message may not be longer than 2,000 characters.'
    }
  };

  var RULES = {
    name: { required: true, normalizer: trimValue, minlength: 2, maxlength: 120, ytName: true },
    email: { required: true, normalizer: trimValue, ytEmail: true, maxlength: 160 },
    phone: { ytPhone: true },
    topic: { required: true },
    message: { required: true, normalizer: trimValue, minlength: 10, maxlength: 2000 }
  };

  function trimValue(value) {
    return $.trim(value);
  }

  function csrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
  }

  /* ---------- Custom validator methods ---------- */
  if ($.validator) {
    $.validator.addMethod('ytName', function (value, element) {
      return this.optional(element) || NAME_RE.test($.trim(value));
    });
    // Stricter than the plugin default: requires a dot in the domain part.
    $.validator.addMethod('ytEmail', function (value, element) {
      return this.optional(element) || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test($.trim(value));
    });
    $.validator.addMethod('ytPhone', function (value, element) {
      var digits = $.trim(value).replace(/[\s\-().]/g, '');
      return this.optional(element) || PHONE_RE.test(digits);
    });
  }

  /* ---------- Feedback helpers ---------- */
  function popup(type, title, text, $form) {
    var btnClass = ($form && $form.data('swalButtonClass')) || 'btn btn-primary px-4';

    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        icon: type,
        title: title,
        text: text,
        confirmButtonText: type === 'success' ? 'Done' : 'OK',
        buttonsStyling: false,
        customClass: { confirmButton: btnClass, popup: 'yt-swal-popup' }
      });
      return;
    }

    if (typeof window.showToast === 'function') {
      window.showToast(text, type === 'error' ? 'danger' : type);
      return;
    }

    if (typeof window.Toastify === 'function') {
      window.Toastify({ text: text, duration: 5000, gravity: 'top', position: 'right', close: true }).showToast();
      return;
    }

    window.alert(text);
  }

  function setStatus($form, type, html) {
    var $box = $form.find('[data-form-status]');
    if (!$box.length) return;
    if (!html) {
      $box.addClass('d-none').removeClass('alert-success alert-danger').empty();
      return;
    }
    $box
      .removeClass('d-none alert-success alert-danger')
      .addClass(type === 'success' ? 'alert-success' : 'alert-danger')
      .html(html);
  }

  function setBusy($form, busy) {
    var $btn = $form.find('[type="submit"]');
    if (busy) {
      $btn.data('original-html', $btn.html());
      $btn.prop('disabled', true).attr('aria-busy', 'true')
        .html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sending…');
      $form.attr('aria-busy', 'true');
    } else {
      $btn.prop('disabled', false).removeAttr('aria-busy');
      if ($btn.data('original-html')) $btn.html($btn.data('original-html'));
      $form.removeAttr('aria-busy');
    }
  }

  function updateCounter($field) {
    var $counter = $('[data-char-count-for="' + $field.attr('id') + '"]');
    if (!$counter.length) return;
    var max = parseInt($field.attr('maxlength'), 10) || 2000;
    var len = ($field.val() || '').length;
    $counter.text(len.toLocaleString('en-IN') + ' / ' + max.toLocaleString('en-IN'));
    $counter.toggleClass('text-danger', len > max);
  }

  /* ---------- Submit ---------- */
  function submitViaAjax($form, validator) {
    setStatus($form, null, null);
    setBusy($form, true);

    $.ajax({
      url: $form.attr('action'),
      method: ($form.attr('method') || 'POST').toUpperCase(),
      data: $form.serialize(),
      dataType: 'json',
      timeout: 20000,
      headers: {
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json'
      }
    })
      .done(function (res) {
        var title = (res && res.title) || 'Sent';
        var message = (res && res.message) || 'Thank you! Your message has been sent.';

        $form[0].reset();
        if (validator) validator.resetForm();
        $form.find('.is-invalid, .is-valid').removeClass('is-invalid is-valid');
        $form.find('textarea[maxlength]').each(function () { updateCounter($(this)); });

        setStatus($form, 'success', '<i class="bi bi-check-circle-fill me-2"></i>' + $('<span>').text(message).html());
        popup('success', title, message, $form);
        $form.trigger('ajax-form:success', [res]);
      })
      .fail(function (xhr, textStatus) {
        var status = xhr.status;
        var res = xhr.responseJSON || {};
        var message;

        if (status === 422 && res.errors) {
          var fieldErrors = {};
          var otherErrors = [];

          $.each(res.errors, function (field, msgs) {
            var text = $.isArray(msgs) ? msgs[0] : msgs;
            if ($form.find('[name="' + field + '"]').filter(':visible').length) {
              fieldErrors[field] = text;
            } else {
              otherErrors.push(text);
            }
          });

          if (validator && !$.isEmptyObject(fieldErrors)) {
            validator.showErrors(fieldErrors);
          } else {
            $.each(fieldErrors, function (field, text) {
              var $f = $form.find('[name="' + field + '"]').addClass('is-invalid');
              $f.siblings('.invalid-feedback.yt-server').remove();
              $('<div class="invalid-feedback yt-server"></div>').text(text).insertAfter($f);
            });
          }

          message = otherErrors.length ? otherErrors.join(' ') : 'Please correct the highlighted fields and try again.';
          setStatus($form, 'error', '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + $('<span>').text(message).html());
          $form.find('.is-invalid').first().trigger('focus');
          return;
        }

        if (status === 429) {
          message = 'Too many attempts. Please wait a minute and try again.';
        } else if (status === 419) {
          message = 'Your session has expired. Please refresh the page and try again.';
        } else if (status === 0 || textStatus === 'timeout') {
          message = 'We could not reach the server. Please check your connection and try again.';
        } else {
          message = res.message && status < 500 ? res.message : 'Something went wrong on our side. Please try again in a moment.';
        }

        setStatus($form, 'error', '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + $('<span>').text(message).html());
        popup('error', 'Not sent', message, $form);
      })
      .always(function () {
        setBusy($form, false);
      });
  }

  /* ---------- Wire up ---------- */
  function init($form) {
    if ($form.data('ajaxFormReady')) return;
    $form.data('ajaxFormReady', true);

    // Browser bubbles would duplicate our inline messages once JS is running.
    $form.attr('novalidate', 'novalidate');

    $form.find('textarea[maxlength]').each(function () {
      var $t = $(this);
      updateCounter($t);
      $t.on('input', function () { updateCounter($t); });
    });

    var validator = null;

    if ($.validator) {
      var rules = {};
      var messages = {};
      $.each(RULES, function (field, rule) {
        if ($form.find('[name="' + field + '"]').length) {
          rules[field] = rule;
          messages[field] = MESSAGES[field];
        }
      });

      // Adopt server-rendered messages (non-JS fallback) so the plugin reuses
      // them instead of adding a second message under the same field.
      $form.find('.invalid-feedback').each(function () {
        var $fb = $(this);
        var $input = $fb.prevAll('input, select, textarea').first();
        if (!$input.length || !$input.attr('id')) return;
        var errId = $input.attr('id') + '-error';
        $fb.attr('id', errId).addClass('yt-field-error');
        $input.attr('aria-describedby', errId);
      });

      validator = $form.validate({
        rules: rules,
        messages: messages,
        ignore: '.yt-hp, :hidden',
        // The label class MUST stay on the message element: the plugin looks
        // messages up by this class, and without it every check adds a new one.
        errorElement: 'div',
        errorClass: 'invalid-feedback yt-field-error',
        validClass: '',
        focusInvalid: true,
        onkeyup: function (element) {
          // Re-check as the user types only once a field has shown an error.
          if ($(element).hasClass('is-invalid')) this.element(element);
        },
        errorPlacement: function (error, element) {
          var $group = element.closest('.input-group');
          error.insertAfter($group.length ? $group : element);
        },
        highlight: function (element) {
          $(element).addClass('is-invalid').attr('aria-invalid', 'true');
        },
        unhighlight: function (element) {
          $(element).removeClass('is-invalid').attr('aria-invalid', 'false');
        },
        submitHandler: function (form) {
          submitViaAjax($(form), validator);
          return false;
        }
      });
    } else {
      // jQuery Validation unavailable: fall back to HTML5 checks, still submit via AJAX.
      $form.on('submit', function (e) {
        e.preventDefault();
        if (this.checkValidity && !this.checkValidity()) {
          $form.find(':invalid').addClass('is-invalid').first().trigger('focus');
          return;
        }
        submitViaAjax($form, null);
      });
      $form.on('input change', '.is-invalid', function () {
        if (this.checkValidity && this.checkValidity()) $(this).removeClass('is-invalid');
      });
    }
  }

  $(function () {
    $('form[data-ajax-form]').each(function () { init($(this)); });
  });

  window.YtAjaxForms = { init: function (form) { init($(form)); } };
})(window.jQuery);
