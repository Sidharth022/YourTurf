/* ============================================================================
   YourTurf — Workspace notifications (topbar bell + popups)
   ----------------------------------------------------------------------------
   Polls /notifications/feed and:
     • keeps the bell badge + dropdown list up to date
     • pops a card for every unread notification this browser hasn't shown yet
       (e.g. a new turf enquiry for an owner, a website enquiry for an admin)
   ============================================================================ */
(function ($) {
  'use strict';

  if (typeof $ !== 'function') return;

  var POLL_MS = 30000;
  var MAX_POPUPS = 3;
  var POPUP_MS = 9000;

  $(function () {
    var $root = $('#ytNotifications');
    if (!$root.length) return;

    var feedUrl = $root.data('feedUrl');
    var readAllUrl = $root.data('readAllUrl');
    var storageKey = 'yt-notif-seen:' + ($root.data('userKey') || 'me');
    var $badge = $root.find('[data-notif-count]');
    var $list = $root.find('[data-notif-list]');
    var $markAll = $root.find('[data-notif-mark-all]');
    var baseTitle = document.title.replace(/^\(\d+\)\s*/, '');
    var timer = null;
    var busy = false;

    function escapeHtml(str) {
      return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function loadSeen() {
      try {
        var raw = window.localStorage.getItem(storageKey);
        var arr = raw ? JSON.parse(raw) : [];
        return $.isArray(arr) ? arr : [];
      } catch (e) {
        return [];
      }
    }

    function saveSeen(ids) {
      try {
        window.localStorage.setItem(storageKey, JSON.stringify(ids.slice(-100)));
      } catch (e) { /* private mode */ }
    }

    function setCount(n) {
      n = parseInt(n, 10) || 0;
      $badge.text(n > 99 ? '99+' : n).toggleClass('d-none', n === 0);
      $markAll.prop('disabled', n === 0);
      $root.find('[data-notif-bell]').attr('aria-label', n ? n + ' unread notifications' : 'Notifications');
      document.title = (n ? '(' + n + ') ' : '') + baseTitle;
    }

    function renderList(items) {
      if (!items || !items.length) {
        $list.html(
          '<div class="ts-notif-empty"><i class="bi bi-bell-slash"></i><div>You\'re all caught up</div>' +
          '<small>New enquiries will appear here.</small></div>'
        );
        return;
      }

      var html = $.map(items, function (item) {
        return (
          '<a class="ts-notif-item' + (item.read ? '' : ' is-unread') + '" href="' + escapeHtml(item.open_url) + '">' +
            '<span class="ts-notif-icon"><i class="bi ' + escapeHtml(item.icon) + '"></i></span>' +
            '<span class="ts-notif-text">' +
              '<span class="ts-notif-title">' + escapeHtml(item.title) + '</span>' +
              '<span class="ts-notif-body">' + escapeHtml(item.body) + '</span>' +
              '<span class="ts-notif-time">' + escapeHtml(item.time_ago) + '</span>' +
            '</span>' +
          '</a>'
        );
      }).join('');

      $list.html(html);
    }

    function popupStack() {
      var $stack = $('#ytNotifPopups');
      if (!$stack.length) {
        $stack = $('<div id="ytNotifPopups" class="yt-notif-popups" aria-live="polite" aria-atomic="false"></div>').appendTo('body');
      }
      return $stack;
    }

    function showPopup(item) {
      var $card = $(
        '<div class="yt-notif-popup" role="status">' +
          '<span class="ts-notif-icon"><i class="bi ' + escapeHtml(item.icon) + '"></i></span>' +
          '<div class="yt-notif-popup-text">' +
            '<div class="ts-notif-title">' + escapeHtml(item.title) + '</div>' +
            '<div class="ts-notif-body">' + escapeHtml(item.body) + '</div>' +
            '<div class="yt-notif-popup-actions">' +
              '<a class="btn btn-sm btn-primary" href="' + escapeHtml(item.open_url) + '">View</a>' +
              '<button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss-popup>Dismiss</button>' +
            '</div>' +
          '</div>' +
          '<button type="button" class="btn-close" aria-label="Close" data-dismiss-popup></button>' +
        '</div>'
      );

      var hideTimer = null;
      function dismiss() {
        clearTimeout(hideTimer);
        $card.addClass('is-leaving');
        setTimeout(function () { $card.remove(); }, 220);
      }
      function arm() { hideTimer = setTimeout(dismiss, POPUP_MS); }

      $card.on('click', '[data-dismiss-popup]', dismiss)
        .on('mouseenter focusin', function () { clearTimeout(hideTimer); })
        .on('mouseleave focusout', arm);

      popupStack().append($card);
      requestAnimationFrame(function () { $card.addClass('is-visible'); });
      arm();
    }

    function showSummaryPopup(extra) {
      showPopup({
        icon: 'bi-bell',
        title: extra + ' more new notification' + (extra > 1 ? 's' : ''),
        body: 'Open the bell in the top bar to see them all.',
        open_url: '#'
      });
      $('#ytNotifPopups .yt-notif-popup').last().find('a.btn-primary').on('click', function (e) {
        e.preventDefault();
        var dd = window.bootstrap && window.bootstrap.Dropdown.getOrCreateInstance($root.find('[data-notif-bell]')[0]);
        if (dd) dd.show();
      });
    }

    function handleFeed(res) {
      var items = (res && res.items) || [];
      setCount(res && res.unread_count);
      renderList(items);

      var seen = loadSeen();
      var fresh = $.grep(items, function (item) {
        return !item.read && $.inArray(item.id, seen) === -1;
      });

      if (fresh.length) {
        // Oldest first so the newest ends up at the bottom of the stack.
        fresh.slice(0, MAX_POPUPS).reverse().forEach(showPopup);
        if (fresh.length > MAX_POPUPS) showSummaryPopup(fresh.length - MAX_POPUPS);
        saveSeen(seen.concat($.map(fresh, function (i) { return i.id; })));
      }
    }

    function poll() {
      if (busy || document.hidden) return;
      busy = true;
      $.ajax({ url: feedUrl, dataType: 'json', cache: false, headers: { Accept: 'application/json' } })
        .done(handleFeed)
        .fail(function (xhr) {
          // Logged out / session expired: stop polling quietly.
          if (xhr.status === 401 || xhr.status === 419) clearInterval(timer);
        })
        .always(function () { busy = false; });
    }

    $markAll.on('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      $.ajax({
        url: readAllUrl,
        method: 'POST',
        dataType: 'json',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' }
      }).done(function () {
        setCount(0);
        $list.find('.is-unread').removeClass('is-unread');
        if (typeof window.showToast === 'function') window.showToast('All notifications marked as read.', 'success');
      });
    });

    // Opening the bell shows the same items, so clear popups out of the way.
    $root.on('show.bs.dropdown', function () {
      $('#ytNotifPopups .yt-notif-popup').addClass('is-leaving');
      setTimeout(function () { $('#ytNotifPopups .yt-notif-popup.is-leaving').remove(); }, 220);
    });

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) poll();
    });

    setCount($badge.text());
    poll();
    timer = setInterval(poll, POLL_MS);
  });
})(window.jQuery);
