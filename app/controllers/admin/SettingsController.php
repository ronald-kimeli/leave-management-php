<?php

namespace app\controllers\admin;

use app\Responses\View;
use app\Services\Settings;
use app\controllers\Controller;

class SettingsController extends Controller
{
    private const int MAX_LOGO_BYTES = 1_048_576;

    public function index()
    {
        return View::render('admin.settings', ['settings' => Settings::all()], 'Settings', null, null, 200);
    }

    public function update(array $data)
    {
        $clean = fn(string $key, int $max): string => mb_substr(trim($data[$key] ?? ''), 0, $max);
        $values = [
            'org_name' => $clean('org_name', 120),
            'org_tagline' => $clean('org_tagline', 120),
            'org_address' => $clean('org_address', 200),
            'org_email' => $clean('org_email', 120),
            'org_phone' => $clean('org_phone', 40),
            'ref_prefix' => strtoupper($clean('ref_prefix', 6)),
            'ref_digits' => $clean('ref_digits', 1),
            'doc_title' => $clean('doc_title', 60),
            'doc_footer' => $clean('doc_footer', 200),
        ];

        $error = match (true) {
            $values['org_name'] === '' || $values['doc_title'] === '' => 'Organisation name and document title are required.',
            $values['org_email'] !== '' && !filter_var($values['org_email'], FILTER_VALIDATE_EMAIL) => 'That email address is not valid.',
            !preg_match('/^[A-Z0-9]{1,6}$/', $values['ref_prefix']) => 'The reference prefix is 1-6 letters or digits.',
            !in_array((int) $values['ref_digits'], range(3, 8), true) => 'Reference numbers use 3 to 8 digits.',
            default => null,
        };
        $error ??= $this->storeLogo($values, isset($data['remove_logo']));

        if ($error) {
            $this->reply('danger', $error);
        }

        Settings::save($values);
        $this->reply('success', 'Settings updated', '/admin/settings');
    }

    /** Puts the new logo (or its removal) into $values; returns an error message when the upload is unusable. */
    private function storeLogo(array &$values, bool $remove): ?string
    {
        $old = Settings::get('logo');
        $file = $_FILES['logo'] ?? null;

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = match (mime_content_type($file['tmp_name'])) {
                'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', default => null,
            };
            if (!$ext || !@getimagesize($file['tmp_name'])) {
                return 'The logo must be a PNG, JPG or WebP image.';
            }
            if ($file['size'] > self::MAX_LOGO_BYTES) {
                return 'The logo must be 1 MB or smaller.';
            }
            $name = 'logo-' . bin2hex(random_bytes(6)) . ".$ext";
            if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/../../../public/uploads/$name")) {
                return 'The logo could not be saved.';
            }
            $values['logo'] = $name;
        } elseif ($remove) {
            $values['logo'] = '';
        } else {
            return null;
        }

        $old && @unlink(__DIR__ . "/../../../public/uploads/$old");
        return null;
    }

    private function reply(string $status, string $message, string|false $redirect = false): never
    {
        echo json_encode(compact('status', 'message', 'redirect'));
        exit;
    }
}
