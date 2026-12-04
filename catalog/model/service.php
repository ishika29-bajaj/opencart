<?php
namespace Opencart\Catalog\Model;

class Service extends \Opencart\System\Engine\Model {
	private function ensureRequestTable(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "service_request` (
			`request_id` int(11) NOT NULL AUTO_INCREMENT, `service_id` int(11) NOT NULL, `customer_id` int(11) NOT NULL DEFAULT 0,
			`service_type` varchar(32) NOT NULL, `package_name` varchar(128) NOT NULL, `customer_name` varchar(128) NOT NULL,
			`email` varchar(96) NOT NULL, `telephone` varchar(32) NOT NULL, `address` text NOT NULL, `booking_date` date NULL,
			`booking_time` varchar(32) NOT NULL, `details` text NOT NULL, `status` varchar(16) NOT NULL DEFAULT 'pending', `date_added` datetime NOT NULL,
			PRIMARY KEY (`request_id`), KEY `service_id` (`service_id`), KEY `customer_id` (`customer_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	public function getService(int $service_id): array {
		$query = $this->db->query("SELECT s.*, sd.title, sd.description, si.* FROM `" . DB_PREFIX . "service` s LEFT JOIN `" . DB_PREFIX . "service_description` sd ON (s.service_id = sd.service_id AND sd.language_id = '" . (int)$this->config->get('config_language_id') . "') LEFT JOIN `" . DB_PREFIX . "service_info` si ON (s.service_id = si.service_id) WHERE s.service_id = '" . (int)$service_id . "' AND s.status = '1'");
		return $query->row;
	}

	public function addRequest(array $data): int {
		$this->ensureRequestTable();
		$this->db->query("INSERT INTO `" . DB_PREFIX . "service_request` SET `service_id` = '" . (int)$data['service_id'] . "', `customer_id` = '" . (int)($data['customer_id'] ?? 0) . "', `service_type` = '" . $this->db->escape($data['service_type']) . "', `package_name` = '" . $this->db->escape($data['package_name']) . "', `customer_name` = '" . $this->db->escape($data['customer_name']) . "', `email` = '" . $this->db->escape($data['email']) . "', `telephone` = '" . $this->db->escape($data['telephone']) . "', `address` = '" . $this->db->escape($data['address']) . "', `booking_date` = " . ($data['booking_date'] ? "'" . $this->db->escape($data['booking_date']) . "'" : "NULL") . ", `booking_time` = '" . $this->db->escape($data['booking_time']) . "', `details` = '" . $this->db->escape($data['details']) . "', `date_added` = NOW() ");
		return $this->db->getLastId();
	}
}
