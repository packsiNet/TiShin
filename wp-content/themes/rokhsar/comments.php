<?php
/**
 * The template for displaying comments
 *
 * @package Dakhl
 */

if (post_password_required()) {
    return;
}
?>

<section id="comments" class="dakhl-comments-section">

    <div class="dakhl-comments-header">
        <div class="dakhl-comments-title-wrap">
            <span class="dakhl-comments-icon">💬</span>
            <h3 class="dakhl-comments-title">
                دیدگاه‌ها و پرسش‌های کاربران
                <span class="dakhl-comments-count-pill">(<?php echo esc_html(\Dakhl\Core\Helper::to_persian_num(get_comments_number())); ?>)</span>
            </h3>
        </div>
        <p class="dakhl-comments-subtitle">شما هم می‌توانید دیدگاه، تجربه یا پرسش خود را درباره این مقاله با ما به اشتراک بگذارید.</p>
    </div>

    <!-- Comment Form -->
    <?php if (comments_open()) : ?>
        <div class="dakhl-comment-form-wrap">
            <?php
            $commenter = wp_get_current_commenter();
            $req = get_option('require_name_email');
            $aria_req = ($req ? " aria-required='true'" : '');

            $fields = [
                'author' => '<div class="dakhl-comment-form-row"><div class="dakhl-comment-input-col"><label for="author">نام و نام خانوادگی ' . ($req ? '<span class="required">*</span>' : '') . '</label><input id="author" name="author" type="text" class="dakhl-comment-input" value="' . esc_attr($commenter['comment_author']) . '" placeholder="مثال: علی رضایی"' . $aria_req . ' /></div>',
                'email'  => '<div class="dakhl-comment-input-col"><label for="email">آدرس ایمیل (منتشر نمی‌شود) ' . ($req ? '<span class="required">*</span>' : '') . '</label><input id="email" name="email" type="email" class="dakhl-comment-input" value="' . esc_attr($commenter['comment_author_email']) . '" placeholder="name@example.com" dir="ltr"' . $aria_req . ' /></div></div>',
            ];

            comment_form([
                'title_reply'          => 'ثبت دیدگاه جدید',
                'title_reply_to'       => 'پاسخ به دیدگاه %s',
                'cancel_reply_link'    => 'انصراف از پاسخ ✕',
                'label_submit'         => 'ارسال دیدگاه 🚀',
                'class_submit'         => 'dakhl-comment-submit-btn',
                'comment_notes_before' => '',
                'comment_notes_after'  => '',
                'fields'               => $fields,
                'comment_field'        => '<div class="dakhl-comment-textarea-wrap"><label for="comment">متن دیدگاه یا پرسش شما <span class="required">*</span></label><textarea id="comment" name="comment" class="dakhl-comment-textarea" rows="4" placeholder="دیدگاه ارزشمند خود را در اینجا بنویسید..." required></textarea></div>',
            ]);
            ?>
        </div>
    <?php endif; ?>

    <!-- Comment List -->
    <?php if (have_comments()) : ?>
        <div class="dakhl-comments-list-wrap">
            <ol class="dakhl-comments-tree">
                <?php
                wp_list_comments([
                    'style'       => 'ol',
                    'short_ping'  => true,
                    'avatar_size' => 48,
                    'callback'    => function($comment, $args, $depth) {
                        $GLOBALS['comment'] = $comment;
                        ?>
                        <li id="comment-<?php comment_ID(); ?>" <?php comment_class('dakhl-comment-item depth-' . $depth); ?>>
                            <div class="dakhl-comment-card">
                                <div class="dakhl-comment-header">
                                    <div class="dakhl-comment-author-info">
                                        <?php echo get_avatar($comment, 44, '', '', ['class' => 'dakhl-comment-avatar']); ?>
                                        <div>
                                            <strong class="dakhl-comment-author-name"><?php echo get_comment_author_link(); ?></strong>
                                            <span class="dakhl-comment-date">📅 <?php echo esc_html(get_comment_date('j F Y - H:i')); ?></span>
                                        </div>
                                    </div>
                                    <div class="dakhl-comment-reply-wrap">
                                        <?php
                                        comment_reply_link(array_merge($args, [
                                            'depth'      => $depth,
                                            'max_depth'  => $args['max_depth'],
                                            'reply_text' => '💬 پاسخ',
                                        ]));
                                        ?>
                                    </div>
                                </div>

                                <div class="dakhl-comment-text">
                                    <?php if ($comment->comment_approved == '0') : ?>
                                        <p class="dakhl-comment-awaiting">دیدگاه شما پس از تأیید مدیر منتشر خواهد شد. ⏳</p>
                                    <?php endif; ?>
                                    <?php comment_text(); ?>
                                </div>
                            </div>
                        <?php
                    },
                ]);
                ?>
            </ol>

            <?php if (get_comment_pages_count() > 1 && get_option('page_comments')) : ?>
                <nav class="dakhl-comments-pagination">
                    <?php paginate_comments_links(); ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="dakhl-comments-empty-state">
            <span class="dakhl-empty-balloon">💭</span>
            <h4>اولین نفری باشید که دیدگاه خود را ثبت می‌کند!</h4>
            <p>نظرات و سوالات شما برای ما و سایر خوانندگان بسیار ارزشمند است.</p>
        </div>
    <?php endif; ?>

</section>
