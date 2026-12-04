<?php
namespace Opencart\Catalog\Controller;

class Service extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('service');
		$service_id = (int)($this->request->get['service_id'] ?? 0);
		$this->load->model('service');
		$service = $this->model_service->getService($service_id);
		if (!$service) { $this->response->redirect($this->url->link('common/home', 'language=' . $this->config->get('config_language'))); return; }
		$data = $service;
		$data['service_id'] = $service_id;
		$data['service_type'] = $service['service_type'] ?? 'general';
		$data['action'] = $this->url->link('service.submit', 'language=' . $this->config->get('config_language') . '&service_id=' . $service_id);
		$data['errors'] = $this->session->data['service_error'] ?? [];
		unset($this->session->data['service_error']);
		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));
		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');
		$this->document->setTitle($service['title']);
		$this->response->setOutput($this->load->view('service', $data));
	}

	public function submit(): void {
		$this->load->language('service');
		$service_id = (int)($this->request->get['service_id'] ?? 0);
		$this->load->model('service');
		$service = $this->model_service->getService($service_id);
		$post = $this->request->post;
		$error = [];
		foreach (['customer_name', 'email', 'telephone'] as $field) if (empty($post[$field])) $error[$field] = $this->language->get('error_required');
		if (!empty($post['email']) && !filter_var($post['email'], FILTER_VALIDATE_EMAIL)) $error['email'] = $this->language->get('error_email');
		if (($service['service_type'] ?? '') === 'mobile_recharge' && (empty($post['mobile_number']) || empty($post['operator']) || empty($post['amount']))) $error['service'] = $this->language->get('error_mobile_fields');
		if (($service['service_type'] ?? '') === 'salon' && (empty($post['booking_date']) || empty($post['salon_service']))) $error['service'] = $this->language->get('error_salon_fields');
		if ($error) { $this->session->data['service_error'] = $error; $this->response->redirect($this->url->link('service', 'language=' . $this->config->get('config_language') . '&service_id=' . $service_id)); return; }
		$details = $post;
		foreach (['customer_name', 'email', 'telephone', 'address', 'booking_date', 'booking_time'] as $key) unset($details[$key]);
		$this->model_service->addRequest(['service_id' => $service_id, 'customer_id' => (int)($this->customer->isLogged() ? $this->customer->getId() : 0), 'service_type' => $service['service_type'] ?? 'general', 'package_name' => $service['package_name'] ?? $service['title'], 'customer_name' => $post['customer_name'], 'email' => $post['email'], 'telephone' => $post['telephone'], 'address' => $post['address'] ?? '', 'booking_date' => $post['booking_date'] ?? '', 'booking_time' => $post['booking_time'] ?? '', 'details' => json_encode($details)]);
		$data = ['heading_title' => $this->language->get('heading_success'), 'text_success' => $this->language->get('text_success'), 'continue' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))];
		$data['header'] = $this->load->controller('common/header'); $data['footer'] = $this->load->controller('common/footer');
		$this->response->setOutput($this->load->view('service_success', $data));
	}
}
