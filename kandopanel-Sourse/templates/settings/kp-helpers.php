<?php
defined('ABSPATH') || exit('No Access!');

/**
 * Helper های رندر UI تنظیمات (کارت، ردیف، سوییچ، ورودی...)
 * فقط ظاهر را می‌سازند؛ name و مقدار پیش‌فرض فیلدها دقیقاً مثل قبل است.
 */

if (!function_exists('kp_t')) {
    // متن فارسی برای سایت‌های فارسی، در غیر این صورت انگلیسی
    function kp_t($en, $fa)
    {
        // اگر برای این متن در فایل ترجمه (.mo) زبان فعلی ترجمه‌ای ثبت شده، همان را بده (عربی، ترکی و...)
        $translated = __($en, SAMYAR_TEXT_DOMAIN);
        if ($translated !== $en) {
            return $translated;
        }

        return (strpos((string)determine_locale(), 'fa') === 0) ? $fa : $en;
    }
}

if (!function_exists('kp_card_open')) {
    /**
     * $opts['depends'] = "name:val1,val2" برای نمایش شرطی کل کارت (مثل kp_row_open).
     * برای OR بین چند فیلد (مثلاً چند افزونه‌ی پنل که هرکدام select جدا دارند)، چند شرط را با "|" جدا کنید:
     * "select_user_panel:cuba|select_admin_panel:cuba" یعنی هرکدام از این دو برقرار باشد، کارت نمایش داده شود.
     */
    function kp_card_open($title, $desc = '', $extra_class = '', $header_extra = '', $opts = [])
    {
        $depends = isset($opts['depends']) ? $opts['depends'] : '';
        echo '<section class="kp-card ' . esc_attr($extra_class) . '"' . ($depends !== '' ? ' data-kp-depends="' . esc_attr($depends) . '"' : '') . '>';
        echo '<header class="kp-card-head"><h4 class="kp-card-title">' . esc_html($title) . '</h4>';
        if ($desc !== '') {
            echo '<p class="kp-card-desc">' . wp_kses_post($desc) . '</p>';
        }
        if ($header_extra !== '') {
            echo $header_extra; // phpcs:ignore WordPress.Security.EscapeOutput -- trusted HTML built by the caller
        }
        echo '</header><div class="kp-card-body">';
    }
}

if (!function_exists('kp_card_close')) {
    function kp_card_close()
    {
        echo '</div></section>';
    }
}

if (!function_exists('kp_collapse_header_extra')) {
    // دکمهٔ حذف + فلش اکاردئون برای کارت‌های تکرارشونده (دکمهٔ شناور، فونت دلخواه و...)
    function kp_collapse_header_extra()
    {
        return '<div class="samyar-actions">'
               . '<span class="remove" uk-icon="close" uk-tooltip="title: ' . esc_attr__('Delete', 'samyar') . '"></span>'
               . '</div>'
               . '<span class="kp-collapse-toggle" aria-hidden="true"><span uk-icon="chevron-down"></span></span>';
    }
}

if (!function_exists('kp_row_open')) {
    /**
     * $opts: for (id کنترل)، stack (کنترل عریض زیر لیبل)، depends ("name:value1,value2")، badge (متن نشان کنار لیبل)،
     *        class (کلاس اضافه روی ردیف، برای JS قدیمی)، hidden (true = ردیف با style="display:none" شروع شود)
     */
    function kp_row_open($label, $desc = '', $opts = [])
    {
        $for     = isset($opts['for']) ? $opts['for'] : '';
        $stack   = !empty($opts['stack']);
        $depends = isset($opts['depends']) ? $opts['depends'] : '';
        $badge   = isset($opts['badge']) ? $opts['badge'] : '';

        $extra_class = isset($opts['class']) ? ' ' . esc_attr($opts['class']) : '';
        $hidden_row  = !empty($opts['hidden']) ? ' style="display:none"' : '';
        echo '<div class="kp-row' . ($stack ? ' kp-row--stack' : '') . $extra_class . '"' . ($depends !== '' ? ' data-kp-depends="' . esc_attr($depends) . '"' : '') . $hidden_row . '>';
        echo '<div class="kp-row-info"><label class="kp-row-label"' . ($for !== '' ? ' for="' . esc_attr($for) . '"' : '') . '>' . esc_html($label);
        if ($badge !== '') {
            echo ' <span class="kp-badge">' . esc_html($badge) . '</span>';
        }
        echo '</label>';
        if ($desc !== '') {
            echo '<p class="kp-row-desc">' . wp_kses_post($desc) . '</p>';
        }
        echo '</div><div class="kp-row-control">';
    }
}

if (!function_exists('kp_row_close')) {
    function kp_row_close()
    {
        echo '</div></div>';
    }
}

if (!function_exists('kp_switch')) {
    // چک‌باکس فعال/غیرفعال (همان hidden=0 + checkbox=1 قبلی)
    // $opts['no_hidden'] = true: بدون hidden=0 (فقط برای حفظ رفتار قدیمی تب‌هایی که اصلاً hidden نداشتند)
    function kp_switch($name, $default, $label, $desc = '', $opts = [])
    {
        $id = 'kp-sw-' . $name;
        $opts['for'] = $id;
        kp_row_open($label, $desc, $opts);
        echo '<label class="kp-switch">';
        if (empty($opts['no_hidden'])) {
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="0">';
        }
        echo '<input class="uk-checkbox kp-switch-input" type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1" ' . checked(kando_get_option($name, $default), 1, false) . '>';
        echo '<span class="kp-switch-ui"></span></label>';
        kp_row_close();
    }
}

if (!function_exists('kp_select')) {
    // $choices = [value => label]
    // $opts['after_options'] = callable: بعد از option های ثابت و داخل select اجرا می‌شود (برای هوک‌هایی که option چاپ می‌کنند)
    function kp_select($name, $choices, $current, $label, $desc = '', $opts = [])
    {
        $id = 'kp-sel-' . $name;
        $opts['for'] = $id;
        kp_row_open($label, $desc, $opts);
        echo '<select class="uk-select" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
        foreach ($choices as $value => $text) {
            echo '<option value="' . esc_attr($value) . '" ' . selected((string)$current, (string)$value, false) . '>' . esc_html($text) . '</option>';
        }
        if (!empty($opts['after_options']) && is_callable($opts['after_options'])) {
            call_user_func($opts['after_options']);
        }
        echo '</select>';
        kp_row_close();
    }
}

if (!function_exists('kp_group_wrap')) {
    // اینپوت با پیشوند/پسوند به سبک بوت‌استرپ (input-group). $prefix قبل و $unit بعد از اینپوت؛ $ltr برای آدرس‌ها (چیدمان چپ‌به‌راست)
    function kp_group_wrap($input_html, $prefix = '', $unit = '', $ltr = false)
    {
        if ($prefix === '' && $unit === '') {
            return $input_html;
        }
        $html = '<div class="kp-input-group"' . ($ltr ? ' dir="ltr"' : '') . '>';
        if ($prefix !== '') {
            $html .= '<span class="kp-addon kp-addon--pre">' . esc_html($prefix) . '</span>';
        }
        $html .= $input_html;
        if ($unit !== '') {
            $html .= '<span class="kp-addon kp-addon--post">' . esc_html($unit) . '</span>';
        }
        return $html . '</div>';
    }
}

if (!function_exists('kp_text')) {
    function kp_text($name, $value, $label, $desc = '', $id = '', $opts = [])
    {
        $id = $id !== '' ? $id : 'kp-in-' . $name;
        $opts['for'] = $id;
        kp_row_open($label, $desc, $opts);
        $rtl = !empty($opts['rtl']); // متن فارسی/عادی، نه لاتین
        $ph  = isset($opts['placeholder']) ? (string)$opts['placeholder'] : '';
        $type = (isset($opts['type']) && $opts['type'] === 'password') ? 'password' : 'text';
        $auto = isset($opts['autocomplete']) ? (string)$opts['autocomplete'] : '';
        $input = '<input type="' . $type . '"' . ($auto !== '' ? ' autocomplete="' . esc_attr($auto) . '"' : '') . ($rtl ? '' : ' dir="ltr"') . ' class="uk-input' . ($rtl ? '' : ' ltr') . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . ($ph !== '' ? ' placeholder="' . esc_attr($ph) . '"' : '') . ' value="' . esc_attr($value) . '">';
        echo kp_group_wrap($input, isset($opts['prefix']) ? $opts['prefix'] : '', isset($opts['unit']) ? $opts['unit'] : '', !empty($opts['group_ltr']));
        kp_row_close();
    }
}

if (!function_exists('kp_number')) {
    // ورودی عددی؛ $attrs مثل ['min'=>3,'step'=>1,'placeholder'=>'15']، $opts['unit'] = پسوند، $opts['prefix'] = پیشوند (input-group)
    function kp_number($name, $value, $label, $desc = '', $id = '', $attrs = [], $opts = [])
    {
        $id = $id !== '' ? $id : 'kp-in-' . $name;
        $opts['for'] = $id;
        $unit = isset($opts['unit']) ? $opts['unit'] : '';
        kp_row_open($label, $desc, $opts);
        $extra = '';
        foreach ($attrs as $attr_name => $attr_value) {
            $extra .= ' ' . esc_attr($attr_name) . '="' . esc_attr($attr_value) . '"';
        }
        $input = '<input type="number" dir="ltr" class="uk-input ltr" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . $extra . '>';
        echo kp_group_wrap($input, isset($opts['prefix']) ? $opts['prefix'] : '', $unit, !empty($opts['group_ltr']));
        kp_row_close();
    }
}

if (!function_exists('kp_textarea')) {
    function kp_textarea($name, $value, $label, $desc = '', $id = '', $rows = 3, $opts = [])
    {
        $id = $id !== '' ? $id : 'kp-ta-' . $name;
        $opts['for']   = $id;
        $opts['stack'] = true;
        kp_row_open($label, $desc, $opts);
        $rtl = !empty($opts['rtl']); // natural text direction (not forced LTR)
        $ph  = isset($opts['placeholder']) ? (string)$opts['placeholder'] : '';
        echo '<textarea class="uk-textarea' . ($rtl ? '' : ' ltr') . '"' . ($rtl ? '' : ' dir="ltr"') . ' rows="' . (int)$rows . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . ($ph !== '' ? ' placeholder="' . esc_attr($ph) . '"' : '') . '>' . esc_textarea($value) . '</textarea>';
        kp_row_close();
    }
}

if (!function_exists('kp_editor')) {
    /**
     * WordPress editor (wp_editor) in a stacked row. The $name is the textarea name and editor id.
     * $opts: editor (extra wp_editor settings), preview (trusted HTML shown in a collapsed box),
     * depends, badge
     */
    function kp_editor($name, $value, $label, $desc = '', $opts = [])
    {
        $opts['for']   = $name;
        $opts['stack'] = true;
        kp_row_open($label, $desc, $opts);
        $settings = ['media_buttons' => false, 'drag_drop_upload' => false];
        if (!empty($opts['editor']) && is_array($opts['editor'])) {
            $settings = array_merge($settings, $opts['editor']);
        }
        echo '<div class="kp-editor">';
        wp_editor($value, $name, $settings);
        if (isset($opts['preview']) && $opts['preview'] !== '') {
            echo '<details class="kp-preview"><summary>' . esc_html__('Default Content Preview', 'samyar') . '</summary>';
            echo '<div class="kp-preview-body">' . $opts['preview'] . '</div></details>';
        }
        echo '</div>';
        kp_row_close();
    }
}

if (!function_exists('kp_upload')) {
    // انتخاب فایل از کتابخانه رسانه (همان markup قبلی samyar-upload-file-wrapper)
    // $opts (اختیاری): depends، badge، hidden_value (مقدار input پنهان اگر با URL نمایشی فرق دارد، مثل شناسه‌ی پیوست)
    function kp_upload($name, $url, $label, $id, $desc = '', $opts = [])
    {
        $opts['stack'] = true;
        kp_row_open($label, $desc, $opts);
        // Array-style names (repeaters) cannot use the old .samyar-remove handler (its selector breaks on brackets)
        $clear_class = (strpos((string)$name, '[') !== false) ? 'kp-upload-clear' : 'samyar-remove';
        ?>
        <div class="samyar-upload-file-wrapper">
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr(isset($opts['hidden_value']) ? $opts['hidden_value'] : $url); ?>">
            <input type="text" dir="ltr" class="samyar-upload-file uk-input" id="<?php echo esc_attr($id); ?>" readonly value="<?php echo esc_attr($url); ?>">
            <a href="#" class="<?php echo esc_attr($clear_class); ?>" data-toggle="<?php echo esc_attr($name); ?>" uk-tooltip="title: <?php echo esc_attr__('Delete', SAMYAR_TEXT_DOMAIN); ?>"><span uk-icon="trash"></span></a>
            <a href="<?php echo esc_attr($url); ?>" class="samyar-url" uk-tooltip="title: <?php echo esc_attr__('View', SAMYAR_TEXT_DOMAIN); ?>" target="_blank"><span uk-icon="link"></span></a>
        </div>
        <?php
        kp_row_close();
    }
}

if (!function_exists('kp_sms_pattern')) {
    /**
     * SMS pattern input with provider-specific sample blocks.
     * The blocks keep the .farazsms / .melipayamak / .smsir classes: admin-scripts.js shows
     * only the block of the selected sms-provider.
     * $samples = ['farazsms' => [lines], 'melipayamak' => [lines], 'smsir' => [lines]] (already translated)
     * $opts: placeholder, badge, depends
     */
    function kp_sms_pattern($name, $value, $label, $samples, $id = '', $opts = [])
    {
        $id = $id !== '' ? $id : 'kp-in-' . $name;
        $ph = isset($opts['placeholder']) ? (string)$opts['placeholder'] : '';
        $opts['for']   = $id;
        $opts['stack'] = true;
        kp_row_open($label, '', $opts);
        echo '<div class="uk-alert-primary kp-sms-sample" uk-alert>';
        foreach ($samples as $provider => $lines) {
            echo '<p class="' . esc_attr($provider) . '"><b>' . esc_html__('Sample Pattern:', 'samyar') . '</b>';
            foreach ($lines as $line) {
                echo '<br>' . esc_html($line);
            }
            echo '</p>';
        }
        echo '</div>';
        echo '<input type="text" dir="ltr" class="uk-input" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . ($ph !== '' ? ' placeholder="' . esc_attr($ph) . '"' : '') . ' value="' . esc_attr($value) . '">';
        kp_row_close();
    }
}
