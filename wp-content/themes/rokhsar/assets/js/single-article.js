/**
 * Single Article Interactive Controller - Dakhl Theme
 * Reading Progress, Clean Auto Table of Contents, Social Share & Scrollspy
 */

(function($) {
  'use strict';

  $(document).ready(function() {
    var $progressBar = $('#dakhl-reading-progress-bar');
    var $content = $('.dakhl-entry-content-body');
    var $toast = $('#dakhl-share-toast');
    var postId = $('article.dakhl-single-content-wrap').attr('id');

    // ==========================================
    // 1. Reading Progress Bar
    // ==========================================
    if ($progressBar.length && $content.length) {
      $(window).on('scroll', function() {
        var contentTop = $content.offset().top;
        var contentHeight = $content.outerHeight();
        var windowHeight = $(window).height();
        var scrollTop = $(window).scrollTop();

        if (scrollTop < contentTop) {
          $progressBar.css('width', '0%');
        } else if (scrollTop > (contentTop + contentHeight - windowHeight)) {
          $progressBar.css('width', '100%');
        } else {
          var progress = ((scrollTop - contentTop) / (contentHeight - windowHeight)) * 100;
          $progressBar.css('width', Math.min(100, Math.max(0, progress)) + '%');
        }
      });
    }

    // ==========================================
    // 2. Auto Generate Table of Contents (TOC)
    // ==========================================
    var $headings = $content.find('h2, h3');
    if ($headings.length >= 2) {
      var $articleToc = $('#dakhl-article-toc');
      var $articleTocList = $('#dakhl-toc-list');
      var $sidebarTocWrap = $('#dakhl-sidebar-toc-wrap');
      var $sidebarTocList = $('#dakhl-sidebar-toc-list');

      var tocHtml = '<ul class="dakhl-toc-items-list">';
      var headingItems = [];
      var h2Counter = 0;

      $headings.each(function(index) {
        var $h = $(this);
        var id = $h.attr('id');
        if (!id) {
          id = 'dakhl-heading-' + (index + 1);
          $h.attr('id', id);
        }
        var rawTitle = $h.text().trim();
        // Clean any pre-existing numbers like "۱. ", "1. ", "۱- ", "1- ", "۱) "
        var cleanTitle = rawTitle.replace(/^[\d\u06F0-\u06F9]+[\.\-\)\s\:]+\s*/, '').trim();
        if (!cleanTitle) cleanTitle = rawTitle;

        var isH3 = $h.is('h3');
        var badgeHtml = '';

        if (!isH3) {
          h2Counter++;
          var numPadded = h2Counter < 10 ? '0' + h2Counter : h2Counter;
          badgeHtml = '<span class="dakhl-toc-num-badge">' + numPadded + '</span>';
          tocHtml += '<li class="dakhl-toc-item dakhl-toc-level-2">' + badgeHtml + '<a href="#' + id + '" data-target="' + id + '">' + cleanTitle + '</a></li>';
        } else {
          badgeHtml = '<span class="dakhl-toc-sub-bullet">•</span>';
          tocHtml += '<li class="dakhl-toc-item dakhl-toc-level-3">' + badgeHtml + '<a href="#' + id + '" data-target="' + id + '">' + cleanTitle + '</a></li>';
        }

        headingItems.push({ id: id, top: $h.offset().top });
      });

      tocHtml += '</ul>';

      if ($sidebarTocList.length) {
        $sidebarTocList.html(tocHtml);
        $sidebarTocWrap.show();
      }

      if ($articleTocList.length) {
        $articleTocList.html(tocHtml);
        // Only show in-content TOC on screens < 992px where sidebar is stacked/hidden
        if ($(window).width() < 992 || !$sidebarTocWrap.length) {
          $articleToc.show();
        }
      }

      // Handle window resize for TOC visibility
      $(window).on('resize', function() {
        if ($(window).width() < 992 || !$sidebarTocWrap.length) {
          if ($articleTocList.children().length) $articleToc.show();
        } else {
          $articleToc.hide();
        }
      });

      // Smooth Jump on TOC click
      $(document).on('click', '.dakhl-toc-nav a, .dakhl-sidebar-toc-nav a', function(e) {
        e.preventDefault();
        var targetId = $(this).attr('href');
        var $target = $(targetId);
        if ($target.length) {
          var headerOffset = 90;
          $('html, body').animate({
            scrollTop: $target.offset().top - headerOffset
          }, 400);
        }
      });

      // ScrollSpy for Sidebar TOC
      $(window).on('scroll', function() {
        var scrollPos = $(window).scrollTop() + 120;
        var currentId = '';

        for (var i = 0; i < headingItems.length; i++) {
          if (scrollPos >= headingItems[i].top) {
            currentId = headingItems[i].id;
          }
        }

        if (currentId) {
          $('.dakhl-sidebar-toc-nav a').removeClass('is-active');
          $('.dakhl-sidebar-toc-nav a[data-target="' + currentId + '"]').addClass('is-active');
        }
      });
    }

    // Toggle Table of Contents
    $(document).on('click', '.dakhl-toc-toggle-btn', function() {
      var $list = $('#dakhl-toc-list');
      var $arrow = $(this).find('.dakhl-toc-arrow');
      var $text = $(this).find('span:first');

      $list.slideToggle(200, function() {
        if ($list.is(':visible')) {
          $arrow.text('▲');
          $text.text('بستن');
        } else {
          $arrow.text('▼');
          $text.text('نمایش');
        }
      });
    });

    // ==========================================
    // 3. Feedback / Helpful Rating Box
    // ==========================================
    var storageKey = 'dakhl_article_feedback_' + (postId || 'global');
    var savedFeedback = localStorage.getItem(storageKey);

    if (savedFeedback) {
      $('.dakhl-feedback-btn[data-type="' + savedFeedback + '"]').addClass('is-active');
    }

    $(document).on('click', '.dakhl-feedback-btn', function() {
      var type = $(this).data('type');
      $('.dakhl-feedback-btn').removeClass('is-active');
      $(this).addClass('is-active');
      localStorage.setItem(storageKey, type);
      showToast(type === 'like' ? 'ممنون از بازخورد مثبت شما! ❤️' : 'بازخورد شما برای بررسی ثبت شد. 🙏');
    });

    // ==========================================
    // 4. Share Link & 1-Click Copy
    // ==========================================
    $(document).on('click', '.dakhl-action-share-btn, .dakhl-copy-url-btn', function(e) {
      e.preventDefault();
      var url = $(this).data('share-url') || $(this).data('url') || window.location.href;
      var title = $(this).data('share-title') || document.title;

      if (navigator.share && /mobile|android|iphone/i.test(navigator.userAgent)) {
        navigator.share({
          title: title,
          url: url
        }).catch(function() {});
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function() {
          showToast('لینک مقاله در حافظه کپی شد! ✅');
        });
      } else {
        var tempInput = document.createElement('input');
        tempInput.value = url;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        showToast('لینک مقاله در حافظه کپی شد! ✅');
      }
    });

    function showToast(msg) {
      if (msg) {
        $toast.find('span').text(msg);
      }
      $toast.addClass('show');
      setTimeout(function() {
        $toast.removeClass('show');
      }, 2800);
    }
  });

})(jQuery);
