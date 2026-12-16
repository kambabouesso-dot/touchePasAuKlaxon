<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\TripController;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Models\AgencyRepository;
use App\Models\TripRepository;
use App\Models\UserRepository;
use App\Services\AuthService;
use App\Services\TripValidator;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Europe/Paris');

$pdo = Database::connect();
$session = new Session();
$session->start();

$auth = new AuthService(new UserRepository($pdo), $session);
View::share('currentUser', $auth->currentUser());
View::share('csrfToken', $session->csrfToken());

$trips = new TripRepository($pdo);

$router = new Router();
$router->get('/', static function () use ($trips, $auth, $session): void {
    (new HomeController($trips, $auth, $session))->index();
});

$authController = new AuthController($auth, $session);
$router->get('/connexion', [$authController, 'showLogin']);
$router->post('/connexion', [$authController, 'login']);
$router->post('/deconnexion', [$authController, 'logout']);

$tripController = new TripController($auth, $session, $trips, new AgencyRepository($pdo), new TripValidator());
$router->get('/trajets/nouveau', [$tripController, 'create']);
$router->post('/trajets', [$tripController, 'store']);
$router->get('/trajets/modifier', [$tripController, 'edit']);
$router->post('/trajets/modifier', [$tripController, 'update']);
$router->post('/trajets/supprimer', [$tripController, 'destroy']);

$adminController = new AdminController($auth, $session, new UserRepository($pdo), new AgencyRepository($pdo), $trips);
$router->get('/admin', [$adminController, 'dashboard']);
$router->get('/admin/utilisateurs', [$adminController, 'users']);
$router->get('/admin/agences', [$adminController, 'agencies']);
$router->post('/admin/agences', [$adminController, 'createAgency']);
$router->get('/admin/agences/modifier', [$adminController, 'editAgency']);
$router->post('/admin/agences/modifier', [$adminController, 'updateAgency']);
$router->post('/admin/agences/supprimer', [$adminController, 'deleteAgency']);
$router->get('/admin/trajets', [$adminController, 'trips']);
$router->post('/admin/trajets/supprimer', [$adminController, 'deleteTrip']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
