<?php

namespace samyar;

use TenQuality\WP\Database\Abstracts\DataModel;
use TenQuality\WP\Database\Traits\DataModelTrait;

class Category extends DataModel
{
    use DataModelTrait;

    /**
     * Data table name in database (without prefix).
     * @var string
     */
    const TABLE = 'samyar_categories';

    /**
     * Data table name in database (without prefix).
     * @var string
     */
    protected $table = self::TABLE;

    /**
     * Primary key column name. Default ID
     * @var string
     */
    protected $primary_key = 'id';

    /**
     * WordPress database object.
     * @var \wpdb
     */
    private $wpdb;

    /**
     * Constructor.
     *
     * @param array $attributes
     * @param mixed $id
     */
    public function __construct($attributes = [], $id = null)
    {
        // فراخوانی سازنده کلاس والد (DataModel)
        parent::__construct($attributes, $id);

    }

    /**
     * Returns list of protected/readonly properties for
     * when saving or updating.
     *
     * @return array
     */
    protected function protected_properties()
    {
        // The following is the default array list
        return [$this->primary_key];
    }

    /**
     * Fetches categories with pagination.
     *
     * @param int $page
     * @param int $per_page
     * @param bool $is_admin
     * @return array
     */
    public function get_categories_old($page, $per_page, $is_admin)
    {
        global $wpdb;
        $offset = ($page - 1) * $per_page;

        $query = "SELECT * FROM {$wpdb->prefix}samyar_categories";
        if (!$is_admin) {
            $query .= " WHERE status = 1";
        }
        $query .= " ORDER BY sort ASC LIMIT %d OFFSET %d";

        return $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
    }

    /**
     * Retrieves categories, filtering for non-admins to show only those with active services.
     *
     * @param int  $page     The current page number for pagination.
     * @param int  $per_page The number of items per page.
     * @param bool $is_admin Whether the current user is an admin.
     * @return array         An array of category objects.
     */
    public function get_categories($page, $per_page, $is_admin)
    {
        global $wpdb;
        $offset = ($page - 1) * $per_page;

        if ($is_admin) {
            // For admins, show all categories without extra checks.
            $query = "SELECT * FROM {$wpdb->prefix}samyar_categories ORDER BY sort ASC LIMIT %d OFFSET %d";
            return $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
        }

        // --- Non-admin logic ---
        // For non-admins, only show categories that contain at least one visible service.
        $user_id = get_current_user_id();

        $categories_table = $wpdb->prefix . 'samyar_categories';
        $services_table = $wpdb->prefix . 'samyar_services';
        $providers_table = $wpdb->prefix . 'samyar_api_provider';
        $disable_table = $wpdb->prefix . 'samyar_user_disable_service';

        // This query joins categories with services and filters them based on visibility rules for non-admins.
        $query = "
        SELECT DISTINCT c.*
        FROM $categories_table c
        INNER JOIN $services_table s ON c.id = s.cate_id
        LEFT JOIN $providers_table p ON s.api_provider_id = p.id
        WHERE c.status = 1
          AND s.status = 1
          AND (s.api_provider_id = 0 OR p.status = 1)";

        if ($user_id) {
            // Exclude services that are specifically disabled for this user.
            $query .= $wpdb->prepare(
                " AND s.id NOT IN (SELECT service_id FROM $disable_table WHERE uid = %d)",
                $user_id
            );
        }

        $query .= " ORDER BY c.sort ASC LIMIT %d OFFSET %d";

        return $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
    }

    /**
     * Gets the total number of categories, considering visibility rules for non-admins.
     *
     * @param bool $is_admin Whether the current user is an admin.
     * @return int           The total count of visible categories.
     */
    public function get_total_categories($is_admin)
    {
        global $wpdb;

        if ($is_admin) {
            // Admins see the count of all categories.
            return (int) $wpdb->get_var("SELECT COUNT(id) FROM {$wpdb->prefix}samyar_categories");
        }

        // --- Non-admin logic ---
        // Non-admins see the count of categories with at least one visible service.
        $user_id = get_current_user_id();

        $categories_table = $wpdb->prefix . 'samyar_categories';
        $services_table = $wpdb->prefix . 'samyar_services';
        $providers_table = $wpdb->prefix . 'samyar_api_provider';
        $disable_table = $wpdb->prefix . 'samyar_user_disable_service';

        $query = "
        SELECT COUNT(DISTINCT c.id)
        FROM $categories_table c
        INNER JOIN $services_table s ON c.id = s.cate_id
        LEFT JOIN $providers_table p ON s.api_provider_id = p.id
        WHERE c.status = 1
          AND s.status = 1
          AND (s.api_provider_id = 0 OR p.status = 1)";

        if ($user_id) {
            $query .= $wpdb->prepare(
                " AND s.id NOT IN (SELECT service_id FROM $disable_table WHERE uid = %d)",
                $user_id
            );
        }

        return (int) $wpdb->get_var($query);
    }

    /**
     * Fetches categories with pagination.
     *
     * @param int $page
     * @param int $per_page
     * @param bool $is_admin
     * @return array
     */
    public function get_category($category_id)
    {
        if (!$category_id) {
            return [];
        }

        global $wpdb;
        $query = "SELECT * FROM {$wpdb->prefix}samyar_categories WHERE status = 1 AND id=%d ORDER BY sort ASC";
        return $wpdb->get_results($wpdb->prepare($query, $category_id));
    }


    public function get_all_categories($page, $per_page, $is_admin)
    {
        global $wpdb;
        $offset = ($page - 1) * $per_page;

        $query = "SELECT * FROM {$wpdb->prefix}samyar_categories";

        $query .= " ORDER BY sort ASC LIMIT %d OFFSET %d";

        return $wpdb->get_results($wpdb->prepare($query, $per_page, $offset));
    }
}