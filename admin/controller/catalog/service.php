<?php
namespace Opencart\Admin\Controller\Catalog;
/**
 * Class Service
 *
 * Can be loaded using $this->load->controller('catalog/service');
 *
 * @package Opencart\Admin\Controller\Catalog
 */
class Service extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('catalog/service');

		$this->document->setTitle($this->language->get('heading_title'));

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('catalog/service', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['add'] = $this->url->link('catalog/service.form', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['delete'] = $this->url->link('catalog/service.delete', 'user_token=' . $this->session->data['user_token']);
		$data['requests'] = $this->url->link('catalog/service_request', 'user_token=' . $this->session->data['user_token']);

		$data['list'] = $this->load->controller('catalog/service.getList');

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/service', $data));
	}

	/**
	 * List
	 *
	 * @return void
	 */
	public function list(): void {
		$this->load->language('catalog/service');

		$this->response->setOutput($this->load->controller('catalog/service.getList'));
	}

	/**
	 * Get List
	 *
	 * @return string
	 */
	public function getList(): string {
		if (isset($this->request->get['sort'])) {
			$sort = (string)$this->request->get['sort'];
		} else {
			$sort = 'id.title';
		}

		if (isset($this->request->get['order'])) {
			$order = (string)$this->request->get['order'];
		} else {
			$order = 'ASC';
		}

		if (isset($this->request->get['page'])) {
			$page = (int)$this->request->get['page'];
		} else {
			$page = 1;
		}

		$service_type = (string)($this->request->get['service_type'] ?? '');

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}
		if ($service_type) $url .= '&service_type=' . $service_type;

		$data['action'] = $this->url->link('catalog/service.list', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['service_type'] = $service_type;

		// Service
		$data['services'] = [];

		$filter_data = [
			'sort'  => $sort,
			'order' => $order,
			'start' => ($page - 1) * $this->config->get('config_pagination_admin'),
			'limit' => $this->config->get('config_pagination_admin')
		];
		$filter_data['service_type'] = $service_type;

		$this->load->model('catalog/service');

		$results = $this->model_catalog_service->getServices($filter_data);

		foreach ($results as $result) {
			$data['services'][] = ['edit' => $this->url->link('catalog/service.form', 'user_token=' . $this->session->data['user_token'] . '&service_id=' . $result['service_id'] . $url)] + $result;
		}

		$url = '';

		if ($order == 'ASC') {
			$url .= '&order=DESC';
		} else {
			$url .= '&order=ASC';
		}

		$data['sort_title'] = $this->url->link('catalog/service.list', 'user_token=' . $this->session->data['user_token'] . '&sort=id.title' . $url);
		$data['sort_sort_order'] = $this->url->link('catalog/service.list', 'user_token=' . $this->session->data['user_token'] . '&sort=i.sort_order' . $url);

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}
		if ($service_type) $url .= '&service_type=' . $service_type;

		$service_total = $this->model_catalog_service->getTotalServices($service_type);

		$data['pagination'] = $this->load->controller('common/pagination', [
			'total' => $service_total,
			'page'  => $page,
			'limit' => $this->config->get('config_pagination_admin'),
			'url'   => $this->url->link('catalog/service.list', 'user_token=' . $this->session->data['user_token'] . $url . '&page={page}')
		]);

		$data['results'] = sprintf($this->language->get('text_pagination'), ($service_total) ? (($page - 1) * $this->config->get('config_pagination_admin')) + 1 : 0, ((($page - 1) * $this->config->get('config_pagination_admin')) > ($service_total - $this->config->get('config_pagination_admin'))) ? $service_total : ((($page - 1) * $this->config->get('config_pagination_admin')) + $this->config->get('config_pagination_admin')), $service_total, ceil($service_total / $this->config->get('config_pagination_admin')));

		$data['sort'] = $sort;
		$data['order'] = $order;

		return $this->load->view('catalog/service_list', $data);
	}

	/**
	 * Form
	 *
	 * @return void
	 */
	public function form(): void {
		$this->load->language('catalog/service');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->document->addScript('view/javascript/ckeditor/ckeditor.js');
		$this->document->addScript('view/javascript/ckeditor/adapters/jquery.js');

		$data['text_form'] = !isset($this->request->get['service_id']) ? $this->language->get('text_add') : $this->language->get('text_edit');

		$url = '';

		if (isset($this->request->get['sort'])) {
			$url .= '&sort=' . $this->request->get['sort'];
		}

		if (isset($this->request->get['order'])) {
			$url .= '&order=' . $this->request->get['order'];
		}

		if (isset($this->request->get['page'])) {
			$url .= '&page=' . $this->request->get['page'];
		}

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('catalog/service', 'user_token=' . $this->session->data['user_token'] . $url)
		];

		$data['save'] = $this->url->link('catalog/service.save', 'user_token=' . $this->session->data['user_token']);
		$data['back'] = $this->url->link('catalog/service', 'user_token=' . $this->session->data['user_token'] . $url);
		$data['customer_link'] = isset($this->request->get['service_id']) ? $this->config->get('config_url') . 'index.php?route=service&service_id=' . (int)$this->request->get['service_id'] : '';

		$service_info = [];

		if (isset($this->request->get['service_id'])) {
			$this->load->model('catalog/service');

			$service_info = $this->model_catalog_service->getService((int)$this->request->get['service_id']);
		}

		if (!empty($service_info)) {
			$data['service_id'] = $service_info['service_id'];
		} else {
			$data['service_id'] = 0;
		}

		// Language
		$this->load->model('localisation/language');

		$data['languages'] = $this->model_localisation_language->getLanguages();

		if (!empty($service_info)) {
			$data['service_description'] = $this->model_catalog_service->getDescriptions($service_info['service_id']);
			$data['service_info'] = $this->model_catalog_service->getServiceInfo($service_info['service_id']);
		} else {
			$data['service_description'] = [];
			$data['service_info'] = [];
		}

		$this->load->model('tool/image');
		$data['service_info']['image'] = $data['service_info']['image'] ?? '';
		$data['service_info']['service_type'] = $data['service_info']['service_type'] ?? 'general';
		$data['service_info']['image_thumb'] = $this->model_tool_image->resize('no_image.png', $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		if ($data['service_info']['image'] && is_file(DIR_IMAGE . html_entity_decode($data['service_info']['image'], ENT_QUOTES, 'UTF-8'))) {
			$data['service_info']['image_thumb'] = $this->model_tool_image->resize($data['service_info']['image'], $this->config->get('config_image_default_width'), $this->config->get('config_image_default_height'));
		}

		// Stores
		$stores = [];

		$stores[] = [
			'store_id' => 0,
			'name'     => $this->config->get('config_name')
		];

		$this->load->model('setting/store');

		$data['stores'] = array_merge($stores, $this->model_setting_store->getStores());

		if (!empty($service_info)) {
			$data['service_store'] = $this->model_catalog_service->getStores($service_info['service_id']);
		} else {
			$data['service_store'] = [0];
		}

		if (!empty($service_info)) {
			$data['status'] = $service_info['status'];
		} else {
			$data['status'] = true;
		}

		if (!empty($service_info)) {
			$data['sort_order'] = $service_info['sort_order'];
		} else {
			$data['sort_order'] = '';
		}

		// SEO
		if (!empty($service_info)) {
			$this->load->model('design/seo_url');

			$data['service_seo_url'] = $this->model_design_seo_url->getSeoUrlsByKeyValue('service_id', $service_info['service_id']);
		} else {
			$data['service_seo_url'] = [];
		}

		// Layout
		$this->load->model('design/layout');

		$data['layouts'] = $this->model_design_layout->getLayouts();

		if (!empty($service_info)) {
			$data['service_layout'] = $this->model_catalog_service->getLayouts($service_info['service_id']);
		} else {
			$data['service_layout'] = [];
		}

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('catalog/service_form', $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('catalog/service');

		$json = [];

		if (!$this->user->hasPermission('modify', 'catalog/service')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$required = [
			'service_id'          => 0,
			'sort_order'              => 0,
			'status'                  => 0,
			'service_description' => [],
			'service_store'       => [],
			'service_layout'      => [],
			'service_seo_url'     => []
			,'service_info'        => []
		];

		$post_info = $this->request->post + $required;

		if (isset($post_info['service_info']['price']) && (float)$post_info['service_info']['price'] < 0) {
			$json['error']['price'] = $this->language->get('error_service_price');
		}

		foreach ($post_info['service_description'] as $language_id => $value) {
			if (!oc_validate_length($value['title'], 1, 64)) {
				$json['error']['title_' . $language_id] = $this->language->get('error_title');
			}

			if (!oc_validate_length($value['meta_title'], 1, 255)) {
				$json['error']['meta_title_' . $language_id] = $this->language->get('error_meta_title');
			}
		}

		// SEO
		if ($post_info['service_seo_url']) {
			$this->load->model('design/seo_url');

			foreach ($post_info['service_seo_url'] as $store_id => $language) {
				foreach ($language as $language_id => $keyword) {
					if (!oc_validate_length($keyword, 1, 64)) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword');
					}

					if (!oc_validate_path($keyword)) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword_character');
					}

					$seo_url_info = $this->model_design_seo_url->getSeoUrlByKeyword($keyword, $store_id);

					if ($seo_url_info && (!isset($post_info['service_id']) || $seo_url_info['key'] != 'service_id' || $seo_url_info['value'] != (int)$post_info['service_id'])) {
						$json['error']['keyword_' . $store_id . '_' . $language_id] = $this->language->get('error_keyword_exists');
					}
				}
			}
		}

		if (isset($json['error']) && !isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		if (!$json) {
			$this->load->model('catalog/service');

			if (!$post_info['service_id']) {
				$json['service_id'] = $this->model_catalog_service->addService($post_info);
			} else {
				$this->model_catalog_service->editService($post_info['service_id'], $post_info);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Delete
	 *
	 * @return void
	 */
	public function delete(): void {
		$this->load->language('catalog/service');

		$json = [];

		if (isset($this->request->post['selected'])) {
			$selected = (array)$this->request->post['selected'];
		} else {
			$selected = [];
		}

		if (!$this->user->hasPermission('modify', 'catalog/service')) {
			$json['error'] = $this->language->get('error_permission');
		}

		if (!$json) {
			$this->load->model('catalog/service');

			foreach ($selected as $service_id) {
				$this->model_catalog_service->deleteService($service_id);
			}

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
