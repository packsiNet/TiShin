/**
 * Articles & Blog Archive Live AJAX Filter & Interactivity
 * @package Dakhl
 */

(function($) {
  'use strict';

  $(document).ready(function() {
    var $gridContainer = $('#dakhl-articles-grid');
    var $paginationContainer = $('#dakhl-pagination-container');
    var $searchInput = $('#dakhl-articles-search-input');
    var $searchClear = $('#dakhl-articles-search-clear');
    var $sortSelect = $('#dakhl-sort-select');
    var $catChips = $('.dakhl-cat-chip');
    var $viewBtns = $('.dakhl-view-btn');
    var $toast = $('#dakhl-share-toast');

    var currentCategory = $('.dakhl-cat-chip.is-active').data('cat') || 'all';
    var currentCatId = $('.dakhl-cat-chip.is-active').data('cat-id') || 0;
    var currentSort = 'latest';
    var currentView = 'grid';
    var currentSearch = '';
    var currentPage = 1;
    var searchTimer = null;
    var isBusy = false;

    // Helper: Run AJAX Query
    function fetchArticles(page) {
      if (isBusy) return;
      isBusy = true;
      currentPage = page || 1;

      $gridContainer.css('opacity', '0.4');

      var postsPerPage = $gridContainer.data('posts-per-page') || 9;

      $.ajax({
        url: dakhlArticlesData.ajaxUrl,
        type: 'POST',
        dataType: 'json',
        data: {
          action: 'dakhl_filter_articles',
          nonce: dakhlArticlesData.nonce,
          page: currentPage,
          posts_per_page: postsPerPage,
          cat_id: currentCatId,
          category: currentCategory,
          search: currentSearch,
          sort: currentSort,
          view: currentView
        },
        success: function(response) {
          if (response.success) {
            $gridContainer.html(response.data.html);
            $paginationContainer.html(response.data.pagination);
            
            // Reapply view class
            $gridContainer.removeClass('view-grid view-list').addClass('view-' + currentView);

            // Smooth scroll to top of grid on page change
            if (currentPage > 1) {
              var gridTop = $('.dakhl-articles-filter-bar').offset().top - 80;
              $('html, body').animate({ scrollTop: gridTop }, 300);
            }
          }
        },
        complete: function() {
          $gridContainer.css('opacity', '1');
          isBusy = false;
        }
      });
    }

    // 1. Category Chips
    $(document).on('click', '.dakhl-cat-chip', function(e) {
      e.preventDefault();
      $('.dakhl-cat-chip').removeClass('is-active');
      $(this).addClass('is-active');
      currentCategory = $(this).data('cat') || 'all';
      currentCatId = $(this).data('cat-id') || 0;
      fetchArticles(1);
    });

    // 2. Sorting Select
    $sortSelect.on('change', function() {
      currentSort = $(this).val();
      fetchArticles(1);
    });

    // 3. Grid / List View Toggle
    $viewBtns.on('click', function(e) {
      e.preventDefault();
      $viewBtns.removeClass('is-active');
      $(this).addClass('is-active');
      currentView = $(this).data('view');
      $gridContainer.removeClass('view-grid view-list').addClass('view-' + currentView);
      $('.dakhl-article-card').removeClass('view-grid view-list').addClass('view-' + currentView);
    });

    // 4. Debounced Live Search
    $searchInput.on('input', function() {
      var val = $(this).val().trim();
      currentSearch = val;

      if (val.length > 0) {
        $searchClear.show();
      } else {
        $searchClear.hide();
      }

      clearTimeout(searchTimer);
      searchTimer = setTimeout(function() {
        fetchArticles(1);
      }, 350);
    });

    // Clear search
    $searchClear.on('click', function() {
      $searchInput.val('').trigger('input').focus();
    });

    // 5. Pagination Clicks
    $(document).on('click', '.dakhl-page-btn, .dakhl-page-num', function(e) {
      e.preventDefault();
      var targetPage = $(this).data('page');
      if (targetPage && targetPage !== currentPage) {
        fetchArticles(targetPage);
      }
    });

    // 6. Share Toast Copy
    $(document).on('click', '.dakhl-share-trigger', function(e) {
      e.preventDefault();
      var url = $(this).data('share-url') || window.location.href;
      
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function() {
          showToast();
        });
      } else {
        var tempInput = document.createElement('input');
        tempInput.value = url;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        showToast();
      }
    });

    function showToast() {
      $toast.addClass('show');
      setTimeout(function() {
        $toast.removeClass('show');
      }, 2500);
    }
  });

})(jQuery);
