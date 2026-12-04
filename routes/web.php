<?php

/**
 * The Lankan Nomad - Web Routes Definition
 * © Orbis Global - 2026
 *
 * Maps HTTP routes to controllers and actions.
 */

/** @var \App\Core\Router $router */

// Page 01: Home
$router->get('/', 'HomeController@index');

// Page 02: Our Services
$router->get('/services', 'ServiceController@index');

// Page 03: Stay in Sri Lanka (with aliases for clean UX and backwards compatibility)
$router->get('/stay-in-sri-lanka', 'StayController@index');
$router->get('/stay', 'StayController@index');
$router->get('/packages', 'StayController@index');

// Page 04: Destinations
$router->get('/destinations', 'DestinationController@index');

// Page 05: Experiences
$router->get('/experiences', 'ExperienceController@index');

// Page 06: About Us
$router->get('/about', 'AboutController@index');

// Page 07: Sri Lanka Guide / Blog
$router->get('/guide', 'GuideController@index');
$router->get('/blog', 'GuideController@index');
$router->post('/guide/feedback', 'GuideController@submitFeedback');
$router->post('/blog/feedback', 'GuideController@submitFeedback');

// Page 08: Frequently Asked Questions
$router->get('/faq', 'FaqController@index');

// Page 09: Contact / Plan Your Stay
$router->get('/contact', 'ContactController@index');
$router->get('/plan-your-stay', 'ContactController@index');
$router->post('/contact', 'ContactController@submit');
$router->post('/plan-your-stay', 'ContactController@submit');

// Page 11 & 12: Legal & Policies
$router->get('/privacy-policy', 'LegalController@privacy');
$router->get('/terms', 'LegalController@terms');
$router->get('/cookie-policy', 'LegalController@cookie');

// Admin Portal Routes
$router->get('/admin/login', 'AdminController@loginForm');
$router->post('/admin/login', 'AdminController@login');
$router->get('/admin/logout', 'AdminController@logout');
$router->post('/admin/logout', 'AdminController@logout');

$router->get('/admin', 'AdminController@dashboard');
$router->get('/admin/messages', 'AdminController@dashboard');
$router->get('/admin/message', 'AdminController@showMessage');
$router->post('/admin/messages/reply', 'AdminController@reply');
$router->post('/admin/messages/delete', 'AdminController@delete');
$router->post('/admin/messages/bulk-delete', 'AdminController@bulkDelete');
$router->post('/admin/messages/toggle-read', 'AdminController@toggleRead');

$router->get('/admin/sent', 'AdminController@sentEmails');
$router->get('/admin/email-preview', 'AdminController@previewEmail');

$router->get('/admin/settings', 'AdminController@settings');
$router->post('/admin/settings', 'AdminController@saveSettings');
$router->post('/admin/settings/test-mail', 'AdminController@sendTestMail');
