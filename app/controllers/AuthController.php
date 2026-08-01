<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Csrf;
use App\Models\Usuario;
use App\Models\Paciente;
use App\Services\AuthService;
use App\Helpers\ValidationHelper;
use App\Helpers\SessionHelper;

/**
 * VitaHome MVP 1.0 — Controlador de Autenticación
 *
 * Gestiona login, registro y logout.
 *
 * Acciones:
 *   showLogin()    → GET  auth/login     → Formulario de login
 *   login()        → POST auth/login     → Procesar login
 *   showRegister() → GET  auth/registro  → Formulario de registro
 *   register()     → POST auth/registro  → Procesar registro
 *   logout()       → GET  auth/logout    → Cerrar sesión
 *
 * Rutas (config/routes.php):
 *   'auth/login'          => ['AuthController', 'showLogin',    'GET',  ['guest']],
 *   'auth/login-post'     => ['AuthController', 'login',        'POST', ['guest']],
 *   'auth/registro'       => ['AuthController', 'showRegister', 'GET',  ['guest']],
 *   'auth/registro-post'  => ['AuthController', 'register',     'POST', ['guest']],
 *   'auth/logout'         => ['AuthController', 'logout',       'GET',  ['auth']],
 *
 * @package App\Controllers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class AuthController extends Controller
{
    /**
     * Servicio de autenticación.
     */
    private AuthService $authService;

    /**
     * Modelo de usuario.
     */
    private Usuario $usuarioModel;

    /**
     * Modelo de paciente.
     */
    private Paciente $pacienteModel;

    /**
     * Constructor — inyecta dependencias.
     */
    public function __construct()
    {
        parent::__construct();

        $this->authService   = new AuthService();
        $this->usuarioModel  = new Usuario();
        $this->pacienteModel = new Paciente();
    }

    // ================================================================
    // LOGIN
    // ================================================================

    /**
     * Muestra el formulario de login.
     *
     * GET auth/login
     * Middleware: guest
     * Vista: views/auth/login.php
     * Layout: auth
     *
     * @return void
     */
    public function showLogin(): void
    {
        $this->view('auth/login', [
            'pageTitle' => 'Iniciar Sesión — VitaHome',
        ], 'auth');
    }

    /**
     * Procesa el formulario de login.
     *
     * POST auth/login-post
     * Middleware: guest
     *
     * Flujo:
     *   1. Validar CSRF
     *   2. Leer email y password
     *   3. Delegar a AuthService::login()
     *   4. Éxito → redirect dashboard
     *   5. Error → flash + redirect login
     *
     * @return never
     */
    public function login(): never
    {
        // 1. Validar token CSRF
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/login', 'error', 'Token de seguridad inválido. Intente de nuevo.');
        }

        // 2. Leer inputs
        $email    = trim((string) $this->post('email', ''));
        $password = (string) $this->post('password', '');

        // 3. Delegar al servicio de autenticación
        $result = $this->authService->login($email, $password, $this->clientIp());

        // 4. Regenerar token CSRF post-submit
        Csrf::regenerate();

        // 5. Evaluar resultado
        if ($result['success']) {
            // P-3 (02 §9.8): un cambio de versión de términos/datos exige
            // re-aceptación en el siguiente ingreso — compuerta aquí
            $usuarioActual = \Core\Session::getUser();
            if ($usuarioActual && (int)($usuarioActual['rol_id'] ?? 0) === 1) {
                $pendientes = (new \App\Services\ConsentimientoGeneralService())
                    ->pendientesDe((int)$usuarioActual['id']);
                if (!empty($pendientes)) {
                    $this->redirect('consentimientos/pendientes');
                }
            }

            $safeReturn = \Core\Session::get('safe_return_url');
            if ($safeReturn) {
                \Core\Session::remove('safe_return_url');
                $this->redirect($safeReturn);
            } else {
                $this->redirect($result['dashboard'] ?? 'auth/login');
            }
        }

        // 6. Login fallido — volver al formulario con error
        $this->flash('error', $result['message']);
        $this->flash('old_email', $email);
        $this->redirect('auth/login');
    }

    // ================================================================
    // RECUPERACIÓN DE CONTRASEÑA
    // ================================================================

    /**
     * GET auth/recuperar — formulario para solicitar el enlace.
     */
    public function showRecuperar(): void
    {
        $this->view('auth/recuperar', [
            'pageTitle' => 'Recuperar Contraseña — VitaHome',
        ], 'auth');
    }

    /**
     * POST auth/recuperar — genera token y envía correo.
     */
    public function postRecuperar(): never
    {
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/recuperar', 'error', 'Token de seguridad inválido. Intente de nuevo.');
        }

        $email = trim((string) $this->post('email', ''));

        $service = new \App\Services\PasswordResetService();
        $result  = $service->solicitar($email, $this->clientIp());

        Csrf::regenerate();

        // Respuesta uniforme (no revela si el email existe)
        $this->redirectWith('auth/login', 'success', $result['message']);
    }

    /**
     * GET auth/restablecer?token=... — formulario de nueva contraseña.
     */
    public function showRestablecer(): void
    {
        $token = (string) ($_GET['token'] ?? '');

        $service = new \App\Services\PasswordResetService();
        if (!$service->validarToken($token)) {
            $this->redirectWith('auth/recuperar', 'error', 'El enlace de recuperación es inválido o ha expirado. Solicita uno nuevo.');
        }

        $this->view('auth/restablecer', [
            'pageTitle' => 'Restablecer Contraseña — VitaHome',
            'token'     => $token,
        ], 'auth');
    }

    /**
     * POST auth/restablecer — aplica la nueva contraseña.
     */
    public function postRestablecer(): never
    {
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/recuperar', 'error', 'Token de seguridad inválido. Intente de nuevo.');
        }

        $token           = (string) $this->post('token', '');
        $password        = (string) $this->post('password', '');
        $passwordConfirm = (string) $this->post('password_confirm', '');

        $service = new \App\Services\PasswordResetService();
        $result  = $service->restablecer($token, $password, $passwordConfirm);

        Csrf::regenerate();

        if ($result['success']) {
            $this->redirectWith('auth/login', 'success', $result['message']);
        }

        $this->flash('error', $result['message']);
        $this->redirect('auth/restablecer?token=' . urlencode($token));
    }

    // ================================================================
    // VERIFICACIÓN DE EMAIL (I-3)
    // ================================================================

    /**
     * GET auth/verificar?token=... — consume el enlace del correo.
     */
    public function verificar(): never
    {
        $token = (string) ($_GET['token'] ?? '');
        $r = (new \App\Services\VerificacionEmailService())->verificar($token, $this->clientIp());
        $this->redirectWith('auth/login', $r['success'] ? 'success' : 'error', $r['message']);
    }

    /**
     * GET auth/reenviar-verificacion — formulario.
     */
    public function showReenviarVerificacion(): void
    {
        $this->view('auth/reenviar_verificacion', [
            'pageTitle' => 'Reenviar Verificación — VitaHome',
        ], 'auth');
    }

    /**
     * POST auth/reenviar-verificacion — respuesta uniforme.
     */
    public function postReenviarVerificacion(): never
    {
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/reenviar-verificacion', 'error', 'Token de seguridad inválido. Intente de nuevo.');
        }
        $email = trim((string) $this->post('email', ''));
        $r = (new \App\Services\VerificacionEmailService())->reenviar($email, $this->clientIp());
        Csrf::regenerate();
        $this->redirectWith('auth/login', 'success', $r['message']);
    }

    // ================================================================
    // REGISTRO
    // ================================================================

    /**
     * Muestra el formulario de registro.
     *
     * GET auth/registro
     * Middleware: guest
     * Vista: views/auth/register.php
     * Layout: auth
     *
     * @return void
     */
    public function showRegister(): void
    {
        $this->view('auth/register', [
            'pageTitle'      => 'Crear Cuenta — VitaHome',
            'documentoTipos' => $this->getDocumentoTipos(),
        ], 'auth');
    }

    /**
     * Procesa el formulario de registro.
     *
     * POST auth/registro-post
     * Middleware: guest
     *
     * Flujo:
     *   1. Validar CSRF
     *   2. Recoger inputs
     *   3. Validar con ValidationHelper
     *   4. Verificar unicidad (email, documento)
     *   5. Crear usuario + paciente en transacción
     *   6. Redirect login con flash success
     *
     * @return never
     */
    public function register(): never
    {
        // 1. Validar CSRF
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/registro', 'error', 'Token de seguridad inválido. Intente de nuevo.');
        }

        // 2. Recoger inputs
        $data = $this->collectRegistrationInput();

        // 3. Validar formato
        $errors = $this->validateRegistrationInput($data);

        if (!empty($errors)) {
            $this->flashOldInput($data);
            $this->flash('error', $errors[0]);
            $this->flash('validation_errors', implode('|', $errors));
            $this->redirect('auth/registro');
        }

        // 4. Verificar unicidad
        $uniquenessError = $this->checkUniqueness($data);

        if ($uniquenessError !== null) {
            $this->flashOldInput($data);
            $this->redirectWith('auth/registro', 'error', $uniquenessError);
        }

        // 5. Crear usuario y paciente en transacción
        try {
            $this->usuarioModel->beginTransaction();

            // Crear usuario
            $usuarioId = $this->usuarioModel->create([
                'rol_id'             => 1, // Paciente
                'email'              => $data['email'],
                'password_hash'      => $this->hashPassword($data['password']),
                'nombre'             => $data['nombre'],
                'apellido'           => $data['apellido'],
                'telefono'           => $data['telefono'] ?: null,
                'documento_tipo'     => $data['documento_tipo'],
                'documento_numero'   => $data['documento_numero'],
                'activo'             => 1,
                'email_verificado'   => 0,
                'token_verificacion' => $this->generateVerificationToken(),
            ]);

            // RBAC (Fase I-1): usuario_roles es la fuente de autorización
            \Core\Database::getInstance()
                ->prepare("INSERT IGNORE INTO usuario_roles (usuario_id, rol_id) VALUES (:uid, 1)")
                ->execute([':uid' => $usuarioId]);

            // Crear perfil de paciente
            $pacienteData = [];

            if (!empty($data['fecha_nacimiento'])) {
                $pacienteData['fecha_nacimiento'] = $data['fecha_nacimiento'];
            }

            if (!empty($data['genero'])) {
                $pacienteData['genero'] = $data['genero'];
            }

            $this->pacienteModel->createForUsuario($usuarioId, $pacienteData);

            $this->usuarioModel->commit();

            // P-3 (02 §2): el checkbox del registro se formaliza — quedan
            // registradas las versiones VIGENTES de términos y datos
            $consentGral = new \App\Services\ConsentimientoGeneralService();
            $consentGral->aceptar($usuarioId, 'terminos', $this->clientIp(), 'registro');
            $consentGral->aceptar($usuarioId, 'datos_personales', $this->clientIp(), 'registro');

            // I-3: correo de verificación REAL (antes el token se generaba
            // pero no existía flujo — la cuenta quedaba inservible)
            try {
                (new \App\Services\VerificacionEmailService())->enviar(
                    $usuarioId, $data['email'],
                    trim($data['nombre'] . ' ' . $data['apellido']),
                    $this->clientIp()
                );
            } catch (\Throwable $e) {
                error_log('Registro: envío de verificación falló: ' . $e->getMessage());
            }
        } catch (\Throwable $e) {
            $this->usuarioModel->rollBack();

            $this->flashOldInput($data);
            $this->redirectWith(
                'auth/registro',
                'error',
                'Error al crear la cuenta. Por favor, intente de nuevo.'
            );
        }

        // 6. Regenerar CSRF y redirigir al login
        Csrf::regenerate();

        $this->redirectWith(
            'auth/login',
            'success',
            'Cuenta creada exitosamente. Revise su correo electrónico para verificar su cuenta.'
        );
    }

    // ================================================================
    // LOGOUT
    // ================================================================

    /**
     * Cierra la sesión del usuario.
     *
     * POST auth/logout
     * Middleware: auth
     *
     * @return never
     */
    public function logout(): never
    {
        // Validar CSRF token
        if (!Csrf::isValid()) {
            $this->redirectWith('auth/login', 'error', 'Token de seguridad inválido.');
        }

        $this->authService->logout();

        // Iniciar nueva sesión para poder usar flash messages
        \Core\Session::start();

        $this->redirectWith('auth/login', 'success', 'Sesión cerrada correctamente.');
    }

    // ================================================================
    // Recolección de Input
    // ================================================================

    /**
     * Recopila los datos del formulario de registro.
     *
     * @return array<string,string>
     */
    private function collectRegistrationInput(): array
    {
        return [
            'nombre'           => trim((string) $this->post('nombre', '')),
            'apellido'         => trim((string) $this->post('apellido', '')),
            'email'            => trim(strtolower((string) $this->post('email', ''))),
            'password'         => (string) $this->post('password', ''),
            'password_confirm' => (string) $this->post('password_confirm', ''),
            'documento_tipo'   => (string) $this->post('documento_tipo', ''),
            'documento_numero' => trim((string) $this->post('documento_numero', '')),
            'telefono'         => trim((string) $this->post('telefono', '')),
            'fecha_nacimiento' => trim((string) $this->post('fecha_nacimiento', '')),
            'genero'           => (string) $this->post('genero', ''),
        ];
    }

    // ================================================================
    // Validación
    // ================================================================

    /**
     * Valida los datos de registro.
     *
     * @param array<string,string> $data Datos del formulario
     *
     * @return array<int,string> Lista de errores (vacía si válido)
     */
    private function validateRegistrationInput(array $data): array
    {
        // Reglas obligatorias
        $rules = [
            'nombre'           => 'required|minLength:2|maxLength:100',
            'apellido'         => 'required|minLength:2|maxLength:100',
            'email'            => 'required|email|maxLength:255',
            'password'         => 'required|passwordStrength',
            'password_confirm' => 'required|match:password',
            'documento_tipo'   => 'required|documentoTipo',
            'documento_numero' => 'required|documento',
        ];

        $labels = [
            'nombre'           => 'nombre',
            'apellido'         => 'apellido',
            'email'            => 'correo electrónico',
            'password'         => 'contraseña',
            'password_confirm' => 'confirmación de contraseña',
            'documento_tipo'   => 'tipo de documento',
            'documento_numero' => 'número de documento',
        ];

        $errors = ValidationHelper::validate($data, $rules, $labels);

        // Validaciones opcionales (solo si tienen valor)
        if (!empty($data['telefono']) && !ValidationHelper::telefono($data['telefono'])) {
            $errors['telefono'][] = 'El teléfono no tiene un formato válido.';
        }

        if (!empty($data['fecha_nacimiento']) && !ValidationHelper::date($data['fecha_nacimiento'])) {
            $errors['fecha_nacimiento'][] = 'La fecha de nacimiento no es válida.';
        }

        if (!empty($data['genero']) && !ValidationHelper::genero($data['genero'])) {
            $errors['genero'][] = 'El género seleccionado no es válido.';
        }

        return ValidationHelper::flatten($errors);
    }

    /**
     * Verifica unicidad de email y documento.
     *
     * @param array<string,string> $data Datos del formulario
     *
     * @return string|null Mensaje de error o null si es único
     */
    private function checkUniqueness(array $data): ?string
    {
        if ($this->usuarioModel->emailExists($data['email'])) {
            return 'Este correo electrónico ya está registrado.';
        }

        if ($this->usuarioModel->documentoExists($data['documento_numero'])) {
            return 'Este número de documento ya está registrado.';
        }

        return null;
    }

    // ================================================================
    // Utilidades
    // ================================================================

    /**
     * Genera el hash BCrypt de una contraseña.
     *
     * Lee el costo de config/app.php['bcrypt_cost'].
     *
     * @param string $password Contraseña en texto plano
     *
     * @return string Hash BCrypt
     */
    private function hashPassword(string $password): string
    {
        $cost = \Core\App::config('bcrypt_cost', 12);

        return password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]);
    }

    /**
     * Genera un token de verificación de email.
     *
     * @return string Token de 64 caracteres hex
     */
    private function generateVerificationToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Retorna los tipos de documento para el formulario.
     *
     * @return array<string,string> Código => Etiqueta
     */
    private function getDocumentoTipos(): array
    {
        return [
            'CC'  => 'Cédula de Ciudadanía',
            'CE'  => 'Cédula de Extranjería',
            'TI'  => 'Tarjeta de Identidad',
            'PP'  => 'Pasaporte',
            'RC'  => 'Registro Civil',
            'NIT' => 'NIT',
            'PA'  => 'Permiso de Asilo',
        ];
    }

    /**
     * Almacena los datos del formulario en flash para repoblar.
     *
     * No almacena contraseñas.
     *
     * @param array<string,string> $data Datos del formulario
     *
     * @return void
     */
    private function flashOldInput(array $data): void
    {
        // Nunca persistir contraseñas en flash
        unset($data['password'], $data['password_confirm']);

        foreach ($data as $key => $value) {
            $this->flash('old_' . $key, $value);
        }
    }
}
