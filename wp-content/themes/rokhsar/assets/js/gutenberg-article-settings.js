/**
 * Gutenberg Document Sidebar Settings Panel for Dakhl Theme
 * Allows editors to easily set Key Takeaways / Highlights, Reading Time, and Layout in Gutenberg.
 */

(function(wp) {
  'use strict';

  if (!wp || !wp.plugins || !wp.editPost || !wp.element || !wp.components || !wp.data) {
    return;
  }

  var registerPlugin = wp.plugins.registerPlugin;
  var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
  var createElement = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var TextareaControl = wp.components.TextareaControl;
  var TextControl = wp.components.TextControl;
  var SelectControl = wp.components.SelectControl;
  var CheckboxControl = wp.components.CheckboxControl;
  var useSelect = wp.data.useSelect;
  var useDispatch = wp.data.useDispatch;

  function DakhlArticleSettingsPanel() {
    var meta = useSelect(function(select) {
      return select('core/editor').getEditedPostAttribute('meta') || {};
    }, []);

    var editPost = useDispatch('core/editor').editPost;

    function updateMetaValue(key, value) {
      var newMeta = {};
      newMeta[key] = value;
      editPost({ meta: newMeta });
    }

    var highlights = (meta && meta._dakhl_post_highlights) ? meta._dakhl_post_highlights : '';
    var readingTime = (meta && meta._dakhl_post_reading_time) ? meta._dakhl_post_reading_time : '';
    var layout = (meta && meta._dakhl_post_layout) ? meta._dakhl_post_layout : 'default';
    var hideToc = meta && meta._dakhl_post_hide_toc === '1';
    var videoUrl = (meta && meta._dakhl_post_video_url) ? meta._dakhl_post_video_url : '';
    var isFeatured = meta && meta._dakhl_is_featured_spotlight === '1';

    return createElement(
      PluginDocumentSettingPanel,
      {
        name: 'dakhl-article-settings-panel',
        title: '✨ چکیده و تنظیمات مقاله رخسار',
        icon: 'media-document',
        initialOpen: true,
        className: 'dakhl-gutenberg-settings-panel'
      },
      createElement(
        Fragment,
        null,
        // 1. Highlights
        createElement(TextareaControl, {
          label: '✨ چکیده و پیام کلیدی مقاله (هایلایت بالای متن):',
          help: 'نکات کلیدی این نوشته را وارد کنید تا در کادر سبز رنگ بالای متن نمایش داده شود.',
          value: highlights,
          rows: 3,
          onChange: function(val) { updateMetaValue('_dakhl_post_highlights', val); }
        }),
        // 2. Reading Time
        createElement(TextControl, {
          label: '⏱️ زمان مطالعه سفارشی:',
          help: 'مثال: ۵ دقیقه (در صورت خالی بودن خودکار محاسبه می‌شود)',
          value: readingTime,
          onChange: function(val) { updateMetaValue('_dakhl_post_reading_time', val); }
        }),
        // 3. Layout Selector
        createElement(SelectControl, {
          label: '📐 ساختار صفحه و سایدبار:',
          value: layout,
          options: [
            { label: 'پیش‌فرض (همراه با سایدبار چسبان)', value: 'default' },
            { label: 'تمام‌عرض بدون سایدبار (Full Width)', value: 'fullwidth' }
          ],
          onChange: function(val) { updateMetaValue('_dakhl_post_layout', val); }
        }),
        // 4. Video URL
        createElement(TextControl, {
          label: '🎥 لینک ویدیو یا صوت شاخص:',
          help: 'لینک ویدیو آپارات / یوتیوب / فایل MP4',
          value: videoUrl,
          onChange: function(val) { updateMetaValue('_dakhl_post_video_url', val); }
        }),
        // 5. Hide TOC
        createElement(CheckboxControl, {
          label: 'مخفی‌سازی فهرست عناوین (TOC) در این نوشته',
          checked: hideToc,
          onChange: function(val) { updateMetaValue('_dakhl_post_hide_toc', val ? '1' : '0'); }
        }),
        // 6. Featured Spotlight
        createElement(CheckboxControl, {
          label: '⭐ تنظیم به عنوان مقاله ویژه سردبیر (Spotlight)',
          help: 'نمایش کارت برجسته این مقاله در بالای صفحه مقالات',
          checked: isFeatured,
          onChange: function(val) { updateMetaValue('_dakhl_is_featured_spotlight', val ? '1' : '0'); }
        })
      )
    );
  }

  registerPlugin('dakhl-article-settings', {
    render: DakhlArticleSettingsPanel,
    icon: 'media-document'
  });

})(window.wp);
