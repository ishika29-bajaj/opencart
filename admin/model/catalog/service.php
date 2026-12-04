<?php
namespace Opencart\Admin\Model\Catalog;
/**
 * Class Service
 *
 * Can be loaded using $this->load->model('catalog/service');
 *
 * @package Opencart\Admin\Model\Catalog
 */
class Service extends \Opencart\System\Engine\Model {
	/**
	 * Add Service
	 *
	 * Create a new service record in the database.
	 *
	 * @param array<string, mixed> $data array of data
	 *
	 * @return int returns the primary key of the new service record
	 *
	 * @example
	 *
	 * $service_data = [
	 *     'service_description' => [],
	 *     'sort_order'              => 0,
	 *     'status'                  => 0
	 * ];
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_id = $this->model_catalog_service->addService($service_data);
	 */
	public function addService(array $data): int {
		$this->ensureInfoTable();
		$this->db->query("INSERT INTO `" . DB_PREFIX . "service` SET `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "'");

		$service_id = $this->db->getLastId();

		foreach ($data['service_description'] as $language_id => $service_description) {
			$this->model_catalog_service->addDescription($service_id, $language_id, $service_description);
		}

		if (isset($data['service_store'])) {
			foreach ($data['service_store'] as $store_id) {
				$this->model_catalog_service->addStore($service_id, $store_id);
			}
		}

		// SEO
		$this->load->model('design/seo_url');

		foreach ($data['service_seo_url'] as $store_id => $language) {
			foreach ($language as $language_id => $keyword) {
				$this->model_design_seo_url->addSeoUrl('service_id', $service_id, $keyword, $store_id, $language_id);
			}
		}

		if (isset($data['service_layout'])) {
			foreach ($data['service_layout'] as $store_id => $layout_id) {
				if ($layout_id) {
					$this->model_catalog_service->addLayout($service_id, $store_id, $layout_id);
				}
			}
		}

		$this->saveServiceInfo($service_id, $data['service_info'] ?? []);

		$this->cache->delete('service');

		return $service_id;
	}

	/**
	 * Edit Service
	 *
	 * Edit service record in the database.
	 *
	 * @param int                  $service_id primary key of the service record
	 * @param array<string, mixed> $data           array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $service_data = [
	 *     'service_description' => [],
	 *     'sort_order'              => 0,
	 *     'status'                  => 1
	 * ];
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->editService($service_id, $service_data);
	 */
	public function editService(int $service_id, array $data): void {
		$this->ensureInfoTable();
		$this->db->query("UPDATE `" . DB_PREFIX . "service` SET `sort_order` = '" . (int)$data['sort_order'] . "', `status` = '" . (bool)($data['status'] ?? 0) . "' WHERE `service_id` = '" . (int)$service_id . "'");

		$this->model_catalog_service->deleteDescriptions($service_id);

		foreach ($data['service_description'] as $language_id => $service_description) {
			$this->model_catalog_service->addDescription($service_id, $language_id, $service_description);
		}

		$this->model_catalog_service->deleteStores($service_id);

		if (isset($data['service_store'])) {
			foreach ($data['service_store'] as $store_id) {
				$this->model_catalog_service->addStore($service_id, $store_id);
			}
		}

		// SEO
		$this->load->model('design/seo_url');

		$this->model_design_seo_url->deleteSeoUrlsByKeyValue('service_id', $service_id);

		foreach ($data['service_seo_url'] as $store_id => $language) {
			foreach ($language as $language_id => $keyword) {
				$this->model_design_seo_url->addSeoUrl('service_id', $service_id, $keyword, $store_id, $language_id);
			}
		}

		$this->model_catalog_service->deleteLayouts($service_id);

		if (isset($data['service_layout'])) {
			foreach ($data['service_layout'] as $store_id => $layout_id) {
				if ($layout_id) {
					$this->model_catalog_service->addLayout($service_id, $store_id, $layout_id);
				}
			}
		}

		$this->saveServiceInfo($service_id, $data['service_info'] ?? []);

		$this->cache->delete('service');
	}

	/**
	 * Delete Service
	 *
	 * Delete service record in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteService($service_id);
	 */
	public function deleteService(int $service_id): void {
		$this->ensureInfoTable();
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service` WHERE `service_id` = '" . (int)$service_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_info` WHERE `service_id` = '" . (int)$service_id . "'");

		$this->model_catalog_service->deleteDescriptions($service_id);
		$this->model_catalog_service->deleteStores($service_id);
		$this->model_catalog_service->deleteLayouts($service_id);

		// SEO
		$this->load->model('design/seo_url');

		$this->model_design_seo_url->deleteSeoUrlsByKeyValue('service_id', $service_id);

		$this->cache->delete('service');
	}

	/**
	 * Get Service
	 *
	 * Get the record of the service record in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return array<string, mixed> service record that has service ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_info = $this->model_catalog_service->getService($service_id);
	 */
	public function getService(int $service_id): array {
		$query = $this->db->query("SELECT DISTINCT * FROM `" . DB_PREFIX . "service` WHERE `service_id` = '" . (int)$service_id . "'");

		return $query->row;
	}

	/** Create the service information table lazily for existing installations. */
	private function ensureInfoTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "service_info` (
			`service_id` int(11) NOT NULL,
			`service_type` varchar(32) NOT NULL DEFAULT 'general',
			`package_name` varchar(128) NOT NULL DEFAULT '',
			`package_description` text NOT NULL,
			`time_period` varchar(64) NOT NULL DEFAULT '',
			`quantity` varchar(64) NOT NULL DEFAULT '',
			`price` decimal(15,4) NOT NULL DEFAULT 0.0000,
			`image` varchar(255) NOT NULL DEFAULT '',
			`benefits` text NOT NULL,
			`extra_benefits` text NOT NULL,
			PRIMARY KEY (`service_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
		$column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "service_info` LIKE 'service_type'");
		if (!$column->num_rows) {
			$this->db->query("ALTER TABLE `" . DB_PREFIX . "service_info` ADD `service_type` varchar(32) NOT NULL DEFAULT 'general' AFTER `service_id`");
		}
	}

	public function getServiceInfo(int $service_id): array {
		$this->ensureInfoTable();
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "service_info` WHERE `service_id` = '" . (int)$service_id . "'");
		return $query->row;
	}

	private function saveServiceInfo(int $service_id, array $data): void {
		$this->ensureInfoTable();
		$service_type = in_array(($data['service_type'] ?? 'general'), ['general', 'mobile_recharge', 'salon', 'repair', 'delivery', 'consulting'], true) ? $data['service_type'] : 'general';
		$this->db->query("REPLACE INTO `" . DB_PREFIX . "service_info` SET `service_id` = '" . (int)$service_id . "', `service_type` = '" . $this->db->escape($service_type) . "', `package_name` = '" . $this->db->escape($data['package_name'] ?? '') . "', `package_description` = '" . $this->db->escape($data['package_description'] ?? '') . "', `time_period` = '" . $this->db->escape($data['time_period'] ?? '') . "', `quantity` = '" . $this->db->escape($data['quantity'] ?? '') . "', `price` = '" . (float)($data['price'] ?? 0) . "', `image` = '" . $this->db->escape($data['image'] ?? '') . "', `benefits` = '" . $this->db->escape($data['benefits'] ?? '') . "', `extra_benefits` = '" . $this->db->escape($data['extra_benefits'] ?? '') . "'");
	}

	private function ensureRequestTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "service_request` (`request_id` int(11) NOT NULL AUTO_INCREMENT, `service_id` int(11) NOT NULL, `customer_id` int(11) NOT NULL DEFAULT 0, `service_type` varchar(32) NOT NULL, `package_name` varchar(128) NOT NULL, `customer_name` varchar(128) NOT NULL, `email` varchar(96) NOT NULL, `telephone` varchar(32) NOT NULL, `address` text NOT NULL, `booking_date` date NULL, `booking_time` varchar(32) NOT NULL, `details` text NOT NULL, `status` varchar(16) NOT NULL DEFAULT 'pending', `date_added` datetime NOT NULL, PRIMARY KEY (`request_id`), KEY `service_id` (`service_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	public function getRequests(array $data = []): array {
		$this->ensureRequestTable();
		$start = max(0, (int)($data['start'] ?? 0)); $limit = max(1, (int)($data['limit'] ?? 20));
		$query = $this->db->query("SELECT r.*, sd.title FROM `" . DB_PREFIX . "service_request` r LEFT JOIN `" . DB_PREFIX . "service_description` sd ON (r.service_id = sd.service_id AND sd.language_id = '" . (int)$this->config->get('config_language_id') . "') ORDER BY r.date_added DESC LIMIT " . $start . "," . $limit);
		return $query->rows;
	}

	public function getTotalRequests(): int {
		$this->ensureRequestTable();
		return (int)$this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "service_request`")->row['total'];
	}

	public function editRequestStatus(int $request_id, string $status): void {
		$this->ensureRequestTable();
		$allowed = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
		if (in_array($status, $allowed, true)) $this->db->query("UPDATE `" . DB_PREFIX . "service_request` SET status = '" . $this->db->escape($status) . "' WHERE request_id = '" . (int)$request_id . "'");
	}

	/**
	 * Get Service(s)
	 *
	 * Get the record of the service records in the database.
	 *
	 * @param array<string, mixed> $data array of filters
	 *
	 * @return array<int, array<string, mixed>> service records
	 *
	 * @example
	 *
	 * $filter_data = [
	 *     'sort'  => 'id.title',
	 *     'order' => 'DESC',
	 *     'start' => 0,
	 *     'limit' => 10
	 * ];
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $results = $this->model_catalog_service->getServices($filter_data);
	 */
	public function getServices(array $data = []): array {
		$this->ensureInfoTable();
		$sql = "SELECT `i`.*, `id`.*, COALESCE(`si`.`service_type`, 'general') AS `service_type` FROM `" . DB_PREFIX . "service` `i` LEFT JOIN `" . DB_PREFIX . "service_description` `id` ON (`i`.`service_id` = `id`.`service_id`) LEFT JOIN `" . DB_PREFIX . "service_info` `si` ON (`i`.`service_id` = `si`.`service_id`) WHERE `id`.`language_id` = '" . (int)$this->config->get('config_language_id') . "'";

		if (!empty($data['service_type'])) {
			$sql .= " AND COALESCE(`si`.`service_type`, 'general') = '" . $this->db->escape($data['service_type']) . "'";
		}

		$sort_data = [
			'id.title',
			'i.sort_order'
		];

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY " . $data['sort'];
		} else {
			$sql .= " ORDER BY `id`.`title`";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$key = md5($sql);

		$service_data = $this->cache->get('service.' . $key);

		if (!$service_data) {
			$query = $this->db->query($sql);

			$service_data = $query->rows;

			$this->cache->set('service.' . $key, $service_data);
		}

		return $service_data;
	}

	/**
	 * Get Total Service(s)
	 *
	 * Get the total number of service records in the database.
	 *
	 * @return int total number of service records
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_total = $this->model_catalog_service->getTotalServices();
	 */
	public function getTotalServices(string $service_type = ''): int {
		$this->ensureInfoTable();
		$sql = "SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "service` `i` LEFT JOIN `" . DB_PREFIX . "service_info` `si` ON (`i`.`service_id` = `si`.`service_id`)";
		if ($service_type) $sql .= " WHERE COALESCE(`si`.`service_type`, 'general') = '" . $this->db->escape($service_type) . "'";
		$query = $this->db->query($sql);

		return (int)$query->row['total'];
	}

	/**
	 * Add Description
	 *
	 * Create a new service description record in the database.
	 *
	 * @param int                  $service_id primary key of the service record
	 * @param int                  $language_id    primary key of the language record
	 * @param array<string, mixed> $data           array of data
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $service_data['service_description'] = [
	 *     'title'            => 'Service Title',
	 *     'description'      => 'Service Description',
	 *     'meta_title'       => 'Meta Title',
	 *     'meta_description' => 'Meta Description',
	 *     'meta_keyword'     => 'Meta Keyword'
	 * ];
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->addDescription($service_id, $language_id, $service_data);
	 */
	public function addDescription(int $service_id, int $language_id, array $data): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "service_description` SET `service_id` = '" . (int)$service_id . "', `language_id` = '" . (int)$language_id . "', `title` = '" . $this->db->escape($data['title']) . "', `description` = '" . $this->db->escape($data['description']) . "', `meta_title` = '" . $this->db->escape($data['meta_title']) . "', `meta_description` = '" . $this->db->escape($data['meta_description']) . "', `meta_keyword` = '" . $this->db->escape($data['meta_keyword']) . "'");
	}

	/**
	 * Delete Descriptions
	 *
	 * Delete service description records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteDescriptions($service_id);
	 */
	public function deleteDescriptions(int $service_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_description` WHERE `service_id` = '" . (int)$service_id . "'");
	}

	/**
	 * Delete Descriptions By Language ID
	 *
	 * Delete service descriptions by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteDescriptionsByLanguageId($language_id);
	 */
	public function deleteDescriptionsByLanguageId(int $language_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_description` WHERE `language_id` = '" . (int)$language_id . "'");
	}

	/**
	 * Get Descriptions
	 *
	 * Get the record of the service description records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return array<int, array<string, string>> description records that have service ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_description = $this->model_catalog_service->getDescriptions($service_id);
	 */
	public function getDescriptions(int $service_id): array {
		$service_description_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "service_description` WHERE `service_id` = '" . (int)$service_id . "'");

		foreach ($query->rows as $result) {
			$service_description_data[$result['language_id']] = $result;
		}

		return $service_description_data;
	}

	/**
	 * Get Descriptions By Language ID
	 *
	 * Get the record of the service descriptions by language records in the database.
	 *
	 * @param int $language_id primary key of the language record
	 *
	 * @return array<int, array<string, string>> description records that have language ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $results = $this->model_catalog_service->getDescriptionsByLanguageId($language_id);
	 */
	public function getDescriptionsByLanguageId(int $language_id): array {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "service_description` WHERE `language_id` = '" . (int)$language_id . "'");

		return $query->rows;
	}

	/**
	 * Add Store
	 *
	 * Create a new service store record in the database.
	 *
	 * @param int $service_id primary key of the service record
	 * @param int $store_id       primary key of the store record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->addStore($service_id, $store_id);
	 */
	public function addStore(int $service_id, int $store_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "service_to_store` SET `service_id` = '" . (int)$service_id . "', `store_id` = '" . (int)$store_id . "'");
	}

	/**
	 * Delete Stores
	 *
	 * Delete service store records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteStores($service_id);
	 */
	public function deleteStores(int $service_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_to_store` WHERE `service_id` = '" . (int)$service_id . "'");
	}

	/**
	 * Delete Stores By Store ID
	 *
	 * Delete service stores by store records in the database.
	 *
	 * @param int $store_id primary key of the store record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteStoresByStoreId($store_id);
	 */
	public function deleteStoresByStoreId(int $store_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_to_store` WHERE `store_id` = '" . (int)$store_id . "'");
	}

	/**
	 * Get Stores
	 *
	 * Get the record of the service store records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return array<int, int> store records that have service ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_store = $this->model_catalog_service->getStores($service_id);
	 */
	public function getStores(int $service_id): array {
		$service_store_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "service_to_store` WHERE `service_id` = '" . (int)$service_id . "'");

		foreach ($query->rows as $result) {
			$service_store_data[] = $result['store_id'];
		}

		return $service_store_data;
	}

	/**
	 * Add Layout
	 *
	 * Create a new service layout record in the database.
	 *
	 * @param int $service_id primary key of the service record
	 * @param int $store_id       primary key of the store record
	 * @param int $layout_id      primary key of the layout record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->addLayout($service_id, $store_id, $layout_id);
	 */
	public function addLayout(int $service_id, int $store_id, int $layout_id): void {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "service_to_layout` SET `service_id` = '" . (int)$service_id . "', `store_id` = '" . (int)$store_id . "', `layout_id` = '" . (int)$layout_id . "'");
	}

	/**
	 * Delete Layouts
	 *
	 * Delete service layout records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteLayouts($service_id);
	 */
	public function deleteLayouts(int $service_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_to_layout` WHERE `service_id` = '" . (int)$service_id . "'");
	}

	/**
	 * Delete Layouts By Layout ID
	 *
	 * Delete service layouts by language records in the database.
	 *
	 * @param int $layout_id primary key of the layout record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteLayoutsByLayoutId($layout_id);
	 */
	public function deleteLayoutsByLayoutId(int $layout_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_to_layout` WHERE `layout_id` = '" . (int)$layout_id . "'");
	}

	/**
	 * Delete Layouts By Store ID
	 *
	 * Delete service layouts by store records in the database.
	 *
	 * @param int $store_id primary key of the store record
	 *
	 * @return void
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $this->model_catalog_service->deleteLayoutsByStoreId($store_id);
	 */
	public function deleteLayoutsByStoreId(int $store_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "service_to_layout` WHERE `store_id` = '" . (int)$store_id . "'");
	}

	/**
	 * Get Layouts
	 *
	 * Get the record of the service layout records in the database.
	 *
	 * @param int $service_id primary key of the service record
	 *
	 * @return array<int, int> layout records that have service ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_layout = $this->model_catalog_service->getLayouts($service_id);
	 */
	public function getLayouts(int $service_id): array {
		$service_layout_data = [];

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "service_to_layout` WHERE `service_id` = '" . (int)$service_id . "'");

		foreach ($query->rows as $result) {
			$service_layout_data[$result['store_id']] = $result['layout_id'];
		}

		return $service_layout_data;
	}

	/**
	 * Get Total Layouts By Layout ID
	 *
	 * Get the total number of service layout records in the database.
	 *
	 * @param int $layout_id primary key of the layout record
	 *
	 * @return int total number of layout records that have layout ID
	 *
	 * @example
	 *
	 * $this->load->model('catalog/service');
	 *
	 * $service_total = $this->model_catalog_service->getTotalLayoutsByLayoutId($layout_id);
	 */
	public function getTotalLayoutsByLayoutId(int $layout_id): int {
		$query = $this->db->query("SELECT COUNT(*) AS `total` FROM `" . DB_PREFIX . "service_to_layout` WHERE `layout_id` = '" . (int)$layout_id . "'");

		return (int)$query->row['total'];
	}
}
