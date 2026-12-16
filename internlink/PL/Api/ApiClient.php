<?php
namespace InternLink\PL\Api;

/**
 * Sends requests from the Presentation tier to the Business tier API over HTTP (cURL).
 * The Presentation tier never calls the BL or the DAL directly: this class is its only
 * connection to the other tiers.
 */
class ApiClient
{
    /**
     * Call one API action and return its "data".
     * Errors returned by the Business tier are thrown again here as
     * ValidationException / BusinessException so the pages can show them.
     */
    public static function call(string $action, array $fields = [], ?array $file = null)
    {
        $body = self::send($action, $fields, $file);
        $result = json_decode($body, true);
        if (!is_array($result) || !array_key_exists('ok', $result)) {
            throw new \RuntimeException('Invalid answer from the Business tier: ' . substr($body, 0, 200));
        }
        if ($result['ok']) {
            return $result['data'];
        }
        if ($result['type'] === 'validation') {
            throw new ValidationException($result['errors'] ?? [], $result['message'] ?? '');
        }
        throw new BusinessException($result['message'] ?? 'Request failed.');
    }

    /** Call an action that answers with a file (the CV). Returns the file bytes. */
    public static function download(string $action, array $fields): string
    {
        $body = self::send($action, $fields, null, $contentType);
        if (strpos((string) $contentType, 'application/pdf') === 0) {
            return $body;
        }
        $result = json_decode($body, true);
        throw new BusinessException($result['message'] ?? 'File not available.');
    }

    /** The HTTP POST request itself. */
    private static function send(string $action, array $fields, ?array $file, &$contentType = null): string
    {
        $fields = ['action' => $action] + $fields;

        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            // A file is forwarded to the Business tier as multipart/form-data
            $fields['cv'] = new \CURLFile($file['tmp_name'], 'application/pdf', $file['name']);
            $postFields = $fields;
        } else {
            $postFields = http_build_query($fields);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, BUSINESS_API_URL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-API-Key: ' . API_KEY]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($response === false) {
            throw new ConnectionException('Cannot reach the Business tier (' . $error . ').');
        }
        return $response;
    }
}
