(function ($) {
  'use strict';

  $(document).ready(function () {

    // 1. SMOOTH & BUG-FREE FAQ ACCORDION
    $('.dakhl-faq-question').on('click', function (e) {
      e.preventDefault();
      var $question = $(this);
      var $item = $question.closest('.dakhl-faq-item');
      var $answer = $item.find('.dakhl-faq-answer');
      var isOpen = $item.hasClass('is-open');

      if (isOpen) {
        $answer.stop(true, true).slideUp(220, function () {
          $item.removeClass('is-open');
        });
        $question.attr('aria-expanded', 'false');
      } else {
        // Close any other open items
        $('.dakhl-faq-item.is-open').each(function () {
          var $otherItem = $(this);
          $otherItem.find('.dakhl-faq-answer').stop(true, true).slideUp(220, function () {
            $otherItem.removeClass('is-open');
          });
          $otherItem.find('.dakhl-faq-question').attr('aria-expanded', 'false');
        });

        // Open current item
        $item.addClass('is-open');
        $question.attr('aria-expanded', 'true');
        $answer.stop(true, true).slideDown(220);
      }
    });

    // 2. ONE-CLICK CLIPBOARD COPY
    $('.dakhl-copy-btn').on('click', function (e) {
      e.preventDefault();
      var textToCopy = $(this).data('copy-text');
      var $btn = $(this);
      var originalHtml = $btn.html();

      if (!textToCopy) return;

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(textToCopy).then(function () {
          showCopyFeedback($btn, originalHtml);
        });
      } else {
        var tempInput = $('<textarea>');
        $('body').append(tempInput);
        tempInput.val(textToCopy).select();
        document.execCommand('copy');
        tempInput.remove();
        showCopyFeedback($btn, originalHtml);
      }
    });

    function showCopyFeedback($btn, originalHtml) {
      $btn.html('<span>کپی شد! ✅</span>');
      $btn.css({ background: '#059669', color: '#ffffff', borderColor: '#059669' });
      setTimeout(function () {
        $btn.html(originalHtml);
        $btn.removeAttr('style');
      }, 2000);
    }

  });
})(jQuery);
