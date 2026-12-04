<?php
namespace Opencart\Admin\Controller\Catalog;

class ServiceRequest extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('catalog/service_request');
		$this->load->model('catalog/service');
		if (!$this->user->hasPermission('access', 'catalog/service')) { $this->response->setOutput($this->language->get('error_permission')); return; }
		$data['heading_title'] = $this->language->get('heading_title');
		$data['breadcrumbs'] = [['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])], ['text' => $data['heading_title'], 'href' => $this->url->link('catalog/service_request', 'user_token=' . $this->session->data['user_token'])]];
		$data['requests'] = $this->model_catalog_service->getRequests(['start' => 0, 'limit' => 100]);
		$data['update'] = $this->url->link('catalog/service_request.update', 'user_token=' . $this->session->data['user_token']);
		$data['header'] = $this->load->controller('common/header'); $data['column_left'] = $this->load->controller('common/column_left'); $data['footer'] = $this->load->controller('common/footer');
		$this->response->setOutput($this->load->view('catalog/service_request', $data));
	}

	public function update(): void {
		$this->load->language('catalog/service_request'); $json = [];
		if (!$this->user->hasPermission('modify', 'catalog/service')) $json['error'] = $this->language->get('error_permission');
		if (!$json) { $this->load->model('catalog/service'); $this->model_catalog_service->editRequestStatus((int)($this->request->post['request_id'] ?? 0), (string)($this->request->post['status'] ?? 'pending')); $json['success'] = $this->language->get('text_success'); }
		$this->response->addHeader('Content-Type: application/json'); $this->response->setOutput(json_encode($json));
	}
}
