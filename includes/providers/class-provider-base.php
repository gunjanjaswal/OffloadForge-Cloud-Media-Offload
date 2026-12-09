<?php
/**
 * Base provider class
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class G33KI_Provider_Base {

    protected $settings;

    public function __construct($settings) {
        $this->settings = $settings;
    }

    /**
     * Resolve a provider slug to its class name using an explicit allowlist.
     *
     * Only the three providers this plugin ships are accepted. Any other value
     * (including anything derived from request input) returns an empty string,
     * so a class name can never be built dynamically from untrusted data.
     *
     * @param string $provider Provider slug: 's3', 'spaces', or 'gcs'.
     * @return string Fully-qualified class name, or '' if not allowed.
     */
    public static function class_for($provider) {
        $allowed = array(
            's3'     => 'G33KI_S3_Provider',
            'spaces' => 'G33KI_Spaces_Provider',
            'gcs'    => 'G33KI_GCS_Provider',
        );

        $provider = is_string($provider) ? strtolower($provider) : '';

        return isset($allowed[$provider]) ? $allowed[$provider] : '';
    }
    
    /**
     * Upload file to cloud storage
     * 
     * @param string $file_path Local file path
     * @param string $remote_path Remote file path
     * @return array Result with 'success' and 'url' or 'message'
     */
    abstract public function upload_file($file_path, $remote_path);
    
    /**
     * Delete file from cloud storage
     * 
     * @param string $remote_path Remote file path
     * @return array Result with 'success' and 'message'
     */
    abstract public function delete_file($remote_path);
    
    /**
     * Test connection to cloud storage
     * 
     * @return array Result with 'success' and 'message'
     */
    abstract public function test_connection();
    
    /**
     * Download file from cloud storage
     *
     * @param string $remote_path Remote file path
     * @return array Result with 'success' and 'body' (file contents) or 'message'
     */
    abstract public function download_file($remote_path);

    /**
     * Check if a file exists in cloud storage
     *
     * @param string $remote_path Remote file path
     * @return bool True if file exists
     */
    abstract public function remote_file_exists($remote_path);

    /**
     * Get file URL
     *
     * @param string $remote_path Remote file path
     * @return string File URL
     */
    abstract public function get_file_url($remote_path);
    
    /**
     * Set file ACL to public-read (used when re-linking existing cloud files)
     *
     * @param string $remote_path Remote file path
     * @return bool True on success
     */
    public function set_public($remote_path) {
        return true; // Override in providers that support it
    }

    /**
     * Default Cache-Control sent with uploads when the setting was never saved.
     */
    const DEFAULT_CACHE_CONTROL = 'public, max-age=31536000, immutable';

    /**
     * Headers to send with an upload: Content-Type plus Cache-Control.
     *
     * Cache-Control comes from the cache_control setting. If the setting has
     * never been saved the default is used; if it was saved blank, no
     * Cache-Control header is sent.
     *
     * @param string $mime MIME type of the file
     * @return array Header name => value
     */
    protected function get_upload_headers($mime) {
        $headers = array('Content-Type' => $mime);

        $cache_control = isset($this->settings['cache_control'])
            ? trim((string) $this->settings['cache_control'])
            : self::DEFAULT_CACHE_CONTROL;

        if ('' !== $cache_control) {
            $headers['Cache-Control'] = $cache_control;
        }

        return $headers;
    }

    /**
     * Get MIME type of file
     */
    protected function get_mime_type($file_path) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        return $mime_type;
    }
}


