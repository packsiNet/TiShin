(function ($) {
  'use strict';

  $(document).ready(function () {

    // 1. SMOOTH FAQ ACCORDION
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
        // Close other open items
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

  });
})(jQuery);
