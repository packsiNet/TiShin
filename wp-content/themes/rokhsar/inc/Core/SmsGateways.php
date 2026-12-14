<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت اتصال و ارسال پیامک از طریق درگاه‌های پیامکی ایران
 * پشتیبانی از آی‌پی‌پنل (فراز اس‌ام‌اس)، ملی‌پیامک، کاوه‌نگار و آنلاین‌پیامک
 */
class SmsGateways {

    /**
     * استانداردسازی شماره موبایل
     */
    public static function normalize_phone($phone) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $phone = str_replace($persian, $english, (string)$phone);
        $phone = str_replace($arabic, $english, $phone);
        $phone = trim($phone);

        $raw_digits = preg_replace('/[^0-9]/', '', $phone);

        if (strpos($raw_digits, '0098') === 0 && strlen($raw_digits) === 14) {
            return '0' . substr($raw_digits, 4);
        } elseif (strpos($raw_digits, '98') === 0 && strlen($raw_digits) === 12) {
            return '0' . substr($raw_digits, 2);
        } elseif (strpos($raw_digits, '09') === 0 && strlen($raw_digits) === 11) {
            return $raw_digits;
        } elseif (strpos($raw_digits, '9') === 0 && strlen($raw_digits) === 10) {
            return '0' . $raw_digits;
        }

        return $raw_digits;
    }

    /**
     * دریافت درگاه فعال پیش‌فرض
     */
    public static function get_active_provider() {
        return Helper::get_option('auth_sms_provider', 'melipayamak');
    }

    /**
     * متد جامع ارسال الگو (پترن خدماتی)
     *
     * @param string $phone شماره موبایل گیرنده
     * @param string $pattern کد الگو یا شناسه قالب
     * @param array $variables آرایه متغیرها به صورت کلید و مقدار
     * @param string $provider نام درگاه پیامکی (اختیاری)
     * @return array نتیجه ارسال
     */
    public static function send_pattern($phone, $pattern, $variables = [], $provider = '') {
        $phone = self::normalize_phone($phone);
        if (empty($phone) || strlen($phone) < 10) {
            return [
                'success'     => false,
                'message'     => 'شماره موبایل گیرنده نامعتبر است.',
                'tracking_id' => '',
                'provider'    => $provider ?: 'unknown',
            ];
        }

        $pattern = trim((string)$pattern);
        if (empty($pattern)) {
            return [
                'success'     => false,
                'message'     => 'کد الگوی پیامک (پترن) مشخص نشده است.',
                'tracking_id' => '',
                'provider'    => $provider ?: 'unknown',
            ];
        }

        if (empty($provider)) {
            $provider = self::get_active_provider();
        }

        switch ($provider) {
            case 'ippanel':
                return self::send_ippanel($phone, $pattern, $variables);

            case 'melipayamak':
                return self::send_melipayamak($phone, $pattern, $variables);

            case 'kavenegar':
                return self::send_kavenegar($phone, $pattern, $variables);

            case 'onlinepayamak':
                return self::send_onlinepayamak($phone, $pattern, $variables);

            default:
                return [
                    'success'     => false,
                    'message'     => 'درگاه پیامکی انتخاب‌شده معتبر نیست.',
                    'tracking_id' => '',
                    'provider'    => $provider,
                ];
        }
    }

    /**
     * ارسال از طریق آی‌پی‌پنل (فراز اس‌ام‌اس و نمایندگی‌ها)
     */
    public static function send_ippanel($phone, $pattern, $variables = []) {
        $username = trim(Helper::get_option('auth_ippanel_username', ''));
        $password = trim(Helper::get_option('auth_ippanel_password', Helper::get_option('auth_ippanel_apikey', '')));
        $from     = trim(Helper::get_option('auth_ippanel_from', '+983000505'));

        if (empty($password)) {
            return [
                'success'     => false,
                'message'     => 'کلید دسترسی یا رمز عبور سامانه آی‌پی‌پنل تعریف نشده است.',
                'tracking_id' => '',
                'provider'    => 'ippanel',
            ];
        }

        // Prepare variables map
        $vars = [];
        if (!empty($variables) && is_array($variables)) {
            foreach ($variables as $k => $v) {
                if ($k === '_tokens' || is_array($v)) {
                    continue;
                }
                $clean_key = trim($k, '%{} ');
                $vars[$clean_key] = (string)$v;
            }
        }

        if (empty($vars)) {
            $default_param = Helper::get_option('auth_ippanel_param', 'code');
            $vars[trim($default_param, '%{} ')] = '---';
        }

        // Determine if credentials represent an API Key
        $is_api_key = empty($username) || strlen($password) >= 20 || strpos($password, '=') !== false || strpos($password, '-') !== false;

        if ($is_api_key) {
            $api2_body = [
                'code'      => $pattern,
                'sender'    => $from,
                'recipient' => $phone,
                'variable'  => $vars,
            ];

            $response = wp_remote_post('https://api2.ippanel.com/api/v1/sms/pattern/normal/send', [
                'headers' => [
                    'apikey'       => $password,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ],
                'body'    => wp_json_encode($api2_body),
                'timeout' => 4,
            ]);

            if (!is_wp_error($response)) {
                $code = wp_remote_retrieve_response_code($response);
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);

                if (($code === 200 || $code === 201) && is_array($data)) {
                    $tracking_id = '';
                    if (!empty($data['data'])) {
                        $tracking_id = is_scalar($data['data']) ? (string)$data['data'] : (string)($data['data']['message_id'] ?? '');
                    }
                    return [
                        'success'     => true,
                        'message'     => 'ارسال با موفقیت انجام شد.',
                        'tracking_id' => $tracking_id,
                        'provider'    => 'ippanel',
                    ];
                }
            }
        }

        // Fallback to REST patterns endpoint
        $rest_body = [
            'uname'     => $username,
            'pass'      => $password,
            'from'      => $from,
            'op'        => 'pattern',
            'pattern_code' => $pattern,
            'to'        => json_encode([$phone]),
            'time'      => '',
            'input_data'=> json_encode($vars),
        ];

        $response = wp_remote_post('https://rest.ippanel.com/v1/messages/patterns/send', [
            'headers' => [
                'Authorization' => 'AccessKey ' . $password,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode($rest_body),
            'timeout' => 4,
        ]);

        if (is_wp_error($response)) {
            return [
                'success'     => false,
                'message'     => 'خطا در برقراری ارتباط با آی‌پی‌پنل: ' . $response->get_error_message(),
                'tracking_id' => '',
                'provider'    => 'ippanel',
            ];
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code === 200 && is_numeric(trim($body)) && (int)$body > 0) {
            return [
                'success'     => true,
                'message'     => 'ارسال با موفقیت انجام شد.',
                'tracking_id' => trim($body),
                'provider'    => 'ippanel',
            ];
        }

        $json = json_decode($body, true);
        if (is_array($json) && (!empty($json['data']) || !empty($json['message_id']))) {
            return [
                'success'     => true,
                'message'     => 'ارسال با موفقیت انجام شد.',
                'tracking_id' => (string)($json['data'] ?? $json['message_id']),
                'provider'    => 'ippanel',
            ];
        }

        return [
            'success'     => false,
            'message'     => 'پاسخ ناموفق از سامانه آی‌پی‌پنل: ' . sanitize_text_field(substr($body, 0, 150)),
            'tracking_id' => '',
            'provider'    => 'ippanel',
        ];
    }

    /**
     * ارسال از طریق ملی‌پیامک (وب‌سرویس اشتراکی خدماتی)
     */
    public static function send_melipayamak($phone, $pattern, $variables = []) {
        $username = trim(Helper::get_option('auth_melipayamak_username', ''));
        $password = trim(Helper::get_option('auth_melipayamak_password', ''));

        if (empty($username) || empty($password)) {
            return [
                'success'     => false,
                'message'     => 'نام کاربری یا رمز عبور ملی‌پیامک وارد نشده است.',
                'tracking_id' => '',
                'provider'    => 'melipayamak',
            ];
        }

        // MeliPayamak BaseServiceNumber expects text as values separated by ';'
        $text_val = '';
        if (is_array($variables) && !empty($variables)) {
            if (!empty($variables['_tokens']) && is_array($variables['_tokens'])) {
                $safe_tokens = array_map(function($tok) {
                    return str_replace(';', ' ', (string)$tok);
                }, array_values($variables['_tokens']));
                $text_val = implode(';', $safe_tokens);
            } else {
                $clean_vals = [];
                foreach ($variables as $k => $v) {
                    if ($k === '_tokens' || is_array($v) || strpos($k, 'token') === 0) {
                        continue;
                    }
                    if (preg_match('/[\x{0600}-\x{06FF}]/u', $k)) {
                        continue;
                    }
                    $clean_vals[] = str_replace(';', ' ', (string)$v);
                }
                $text_val = !empty($clean_vals) ? implode(';', $clean_vals) : implode(';', array_map('strval', array_filter($variables, 'is_scalar')));
            }
        } elseif (is_scalar($variables)) {
            $text_val = (string)$variables;
        }

        $api_url = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';
        $body = [
            'username' => $username,
            'password' => $password,
            'text'     => $text_val,
            'to'       => $phone,
            'bodyId'   => (int) $pattern,
        ];

        $response = wp_remote_post($api_url, [
            'body'    => $body,
            'timeout' => 4,
        ]);

        if (is_wp_error($response)) {
            return [
                'success'     => false,
                'message'     => 'خطا در ارتباط با سرور ملی‌پیامک: ' . $response->get_error_message(),
                'tracking_id' => '',
                'provider'    => 'melipayamak',
            ];
        }

        $body_response = wp_remote_retrieve_body($response);
        $json = json_decode($body_response, true);

        if (isset($json['RetStatus']) && (int)$json['RetStatus'] === 1) {
            $tracking = isset($json['Value']) ? (string)$json['Value'] : 'OK';
            return [
                'success'     => true,
                'message'     => 'پیامک با موفقیت از طریق ملی‌پیامک ارسال گردید.',
                'tracking_id' => $tracking,
                'provider'    => 'melipayamak',
            ];
        }

        if (isset($json['Value']) && strlen((string)$json['Value']) >= 14) {
            return [
                'success'     => true,
                'message'     => 'پیامک با موفقیت از طریق ملی‌پیامک ارسال گردید.',
                'tracking_id' => (string)$json['Value'],
                'provider'    => 'melipayamak',
            ];
        }

        $error_msg = 'خطا در ارسال ملی‌پیامک';
        if (!empty($json['StrRetStatus'])) {
            $error_msg .= ' (' . sanitize_text_field($json['StrRetStatus']) . ')';
        }

        return [
            'success'     => false,
            'message'     => $error_msg,
            'tracking_id' => '',
            'provider'    => 'melipayamak',
        ];
    }

    /**
     * ارسال از طریق کاوه‌نگار (سرویس اعتبارسنجی پترن)
     */
    public static function send_kavenegar($phone, $pattern, $variables = []) {
        $apikey = trim(Helper::get_option('auth_kavenegar_apikey', ''));

        if (empty($apikey)) {
            return [
                'success'     => false,
                'message'     => 'کلید وب‌سرویس سامانه کاوه‌نگار وارد نشده است.',
                'tracking_id' => '',
                'provider'    => 'kavenegar',
            ];
        }

        // Kavenegar requires token, token2, token3, token10, token20
        $params = [
            'receptor' => $phone,
            'template' => $pattern,
        ];

        $tokens = [];
        if (!empty($variables['_tokens']) && is_array($variables['_tokens'])) {
            $tokens = array_values($variables['_tokens']);
        } elseif (is_array($variables)) {
            foreach ($variables as $k => $v) {
                if ($k === '_tokens' || is_array($v) || strpos($k, 'token') === 0 || preg_match('/[\x{0600}-\x{06FF}]/u', $k)) {
                    continue;
                }
                $tokens[] = (string)$v;
            }
        } elseif (is_scalar($variables)) {
            $tokens = [(string)$variables];
        }

        if (isset($tokens[0])) {
            $params['token'] = str_replace(' ', '-', (string)$tokens[0]);
        }
        if (isset($tokens[1])) {
            $params['token2'] = str_replace(' ', '-', (string)$tokens[1]);
        }
        if (isset($tokens[2])) {
            $params['token3'] = str_replace(' ', '-', (string)$tokens[2]);
        }
        if (isset($tokens[3])) {
            $params['token10'] = str_replace(' ', '-', (string)$tokens[3]);
        }
        if (isset($tokens[4])) {
            $params['token20'] = str_replace(' ', '-', (string)$tokens[4]);
        }

        // Also map named tokens if provided directly
        if (is_array($variables)) {
            foreach (['token', 'token2', 'token3', 'token10', 'token20'] as $t) {
                if (!empty($variables[$t]) && is_scalar($variables[$t])) {
                    $params[$t] = str_replace(' ', '-', (string)$variables[$t]);
                }
            }
        }

        $api_url = "https://api.kavenegar.com/v1/{$apikey}/verify/lookup.json";

        $response = wp_remote_post($api_url, [
            'body'    => $params,
            'timeout' => 4,
        ]);

        if (is_wp_error($response)) {
            return [
                'success'     => false,
                'message'     => 'خطا در ارتباط با سرور کاوه‌نگار: ' . $response->get_error_message(),
                'tracking_id' => '',
                'provider'    => 'kavenegar',
            ];
        }

        $body_response = wp_remote_retrieve_body($response);
        $json = json_decode($body_response, true);

        if (isset($json['return']['status']) && (int)$json['return']['status'] === 200) {
            $tracking = !empty($json['entries'][0]['messageid']) ? (string)$json['entries'][0]['messageid'] : 'OK';
            return [
                'success'     => true,
                'message'     => 'پیامک با موفقیت از طریق کاوه‌نگار ارسال گردید.',
                'tracking_id' => $tracking,
                'provider'    => 'kavenegar',
            ];
        }

        $msg = !empty($json['return']['message']) ? sanitize_text_field($json['return']['message']) : 'خطای نامشخص کاوه‌نگار';
        return [
            'success'     => false,
            'message'     => 'پاسخ کاوه‌نگار: ' . $msg,
            'tracking_id' => '',
            'provider'    => 'kavenegar',
        ];
    }

    /**
     * ارسال از طریق آنلاین پیامک
     */
    public static function send_onlinepayamak($phone, $pattern, $variables = []) {
        $apikey = trim(Helper::get_option('auth_onlinepayamak_apikey', ''));
        $type   = Helper::get_option('auth_onlinepayamak_type', 'sms');

        if (empty($apikey)) {
            return [
                'success'     => false,
                'message'     => 'کلید وب‌سرویس سامانه آنلاین پیامک وارد نشده است.',
                'tracking_id' => '',
                'provider'    => 'onlinepayamak',
            ];
        }

        $first_val = '';
        if (!empty($variables['_tokens']) && is_array($variables['_tokens']) && isset($variables['_tokens'][0])) {
            $first_val = (string)$variables['_tokens'][0];
        } elseif (is_array($variables) && !empty($variables)) {
            foreach ($variables as $k => $v) {
                if ($k === '_tokens' || is_array($v)) {
                    continue;
                }
                $first_val = (string)$v;
                break;
            }
        } elseif (is_scalar($variables)) {
            $first_val = (string)$variables;
        }

        $default_param = Helper::get_option('auth_onlinepayamak_param', 'token');
        $param_key = trim($default_param, '%{} ');
        if (empty($param_key)) {
            $param_key = 'token';
        }

        $res = Helper::send_onlinepayamak_sms($phone, $first_val, $apikey, $pattern, $param_key, '', $type);

        return [
            'success'     => !empty($res['success']),
            'message'     => !empty($res['message']) ? $res['message'] : '',
            'tracking_id' => !empty($res['tracking_id']) ? (string)$res['tracking_id'] : '',
            'provider'    => 'onlinepayamak',
        ];
    }
}
