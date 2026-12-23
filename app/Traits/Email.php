<?php

namespace App\Traits;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\models\User;

trait Email
{
    public $controller = [
        [
            'name'=> 'Maria Guerrero',
            'email'=> 'Maria.Guerrero@bullmarketing.com.co'
        ],
        [
            'name'=> 'Jullieth Castro',
            'email'=> 'Analista.Controller@bullmarketing.com.co'
        ],
        [
            
            'name'=> 'Katherine Galvis',
            'email'=> 'Katherine.Galvis@bullmarketing.com.co'
        ],
        [
            
            'name'=> 'Carlos Gómez',
            'email'=> 'Carlos.Gomez@bullmarketing.com.co'
        ],
    ];

    public $produccion = [
        [
            'name'=> 'Fernando Paez',
            'email'=> 'fernando.paez@bullmarketing.com.co'
        ],
        [
            'name'=> 'Hanny Yesid',
            'email'=> 'Director.Produccion@bullmarketing.com.co'
        ],
    ];

    public $contabilidad = [
        [
            'name'=> 'Diana Bohorquez',
            'email'=> 'diana.bohorquez@bullmarketing.com.co'
        ],
        [
            'name'=> 'Facturación Proveedores',
            'email'=> 'facturacion.proveedores@bullmarketing.com.co'
        ],
        [
            'name'=> 'Auxiliar Contable',
            'email'=> 'auxiliar.contable@bullmarketing.com.co'
        ]
    ];
    public $lider_comercial = [
        [
            'name' => 'Lady Ortiz',
            'email' => 'lady.ortiz@bullmarketing.com.co'
        ],
        [
            'name' => 'Leonardo Guarin',
            'email' => 'Leonardo.Guarin@bullmarketing.com.co'
        ],
        [
            'name' => 'Paula Garnica',
            'email' => 'Paula.Garnica@bullmarketing.com.co'
        ],
    ];
    public $tesoreria = [
        [
            'name'=> 'Tesorería',
            'email'=> 'crm.Ligia.Torres@bullmarketing.com.co'
        ],
    ];

    /* PRESUPEUSTOS */
    public function presupuestoValidacionLiderComercial($presto, $user)
    {
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN CRM";

        if ($presto->cod_cc) {
            $body = "El presupuesto <b>{$presto->gestion->nom_proyecto_cot}</b> con centro de costos: <b>{$presto->cod_cc}</b> de <b>{$user->name}</b> fué actualizado.";
        } else {
            $body = "<b>{$user->name}</b> ha generado el presupuesto para el proyecto: <b>{$presto->gestion->nom_proyecto_cot}</b> y solicita aprobación.";
        }

        if ($presto->justificacion) {
            $body .= "<br><b>{$user->name}</b> ha realizado las siguientes observaciones: {$presto->justificacion}.";
        }

        $lideres = $user->lideres()->get();

        foreach ($lideres as $lider) {
            $recipients[] = [
                'name'  => $lider->name,
                'email' => $lider->email,
            ];
        }

        if (empty($recipients)) {
            array_push($recipients, ...$this->lider_comercial);
        }

        $altBody = "NOTIFICACIÓN CRM";
        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }
    
    public function presupuestoAprobacion($presto, $user){
        $subject = "NOTIFICACIÓN CRM";
        $recipients = [];
        $cc = [];

        // COMPRAS - Alejo / CLARO JHONY
        if ($presto->margen_proy > 35 && (!$presto->gestion->claro)){
            $admin_id = 30;
        }elseif ($presto->margen_proy > 35 && $presto->gestion->claro){
            $admin_id = 36;
        }elseif ($presto->margen_proy < 35 && (!$presto->gestion->claro)){
            $admin_id = 8;

            // array_push($recipients, [
            //     'name'=> 'Adriana Trujillo',
            //     'email'=> 'adriana.trujillo@bullmarketing.com.co',
            // ]);

            // array_push($recipients, [
            //     'name'=> 'Cristian Rodriguez',
            //     'email'=> 'cristhian.rodriguez@bullmarketing.com.co'
            // ]);
        }elseif ($presto->margen_proy < 35 && $presto->gestion->claro){
            $admin_id = 10;

            array_push($recipients, [
                'name'=> 'Sebastian Beltran',
                'email'=> 'sebastian.beltran@bullmarketing.com.co'
            ]);
        }

        $recipient = User::select('name', 'email')->find($admin_id);
        array_push($recipients, [
            'name'=> $recipient->name,
            'email'=> $recipient->email
        ]);

        // array_push($recipients, [
        //     'name'=> 'Nefer Barragan',
        //     'email'=> 'Neffer.Barragan@bullmarketing.com.co'
        // ]);

        if ($presto->cod_cc){
            $body = "El presupuesto <b>{$presto->gestion->nom_proyecto_cot}</b> con centro de costos: <b>{$presto->cod_cc}</b> de <b>{$user->name}</b> fué actualizado.";
        }else {
            $body = "<b>{$user->name}</b> ha generado el presupuesto para el proyecto: <b>{$presto->gestion->nom_proyecto_cot}</b> y solicita aprobación.";
        }

        if ($presto->justificacion){
            $body .= "<br><b>{$user->name}</b> ha realizado las siguientes observaciones: {$presto->justificacion}.";
        }

        $altBody = "NOTIFICACIÓN CRM";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function presupuestoAprobado($user, $gestion, $justificacion, $cod_cc = null){
        $subject = "PRESUPUESTO ".$gestion->nom_proyecto_cot." APROBADO";
        $body = "El presupuesto del proyecto: <b>{$gestion->nom_proyecto_cot}</b> ha sido APROBADO con el siguiente centro de costos: <b>{$cod_cc}</b>.";

        if ($justificacion){
            $body .= "<br>El equipo de compras ha realizado las siguientes observaciones: {$justificacion}.";
        }

        $altBody = "Se ha Aprobado el presupuesto: ".$gestion->nom_proyecto_cot;
        $recipients = [];
        $cc = $user->asistente;

        if ($gestion->presupuesto->margen_proy < 35 && (!$gestion->claro)){
            $admin_id = 8;

            // array_push($recipients, [
            //     'name'=> 'Adriana Trujillo',
            //     'email'=> 'adriana.trujillo@bullmarketing.com.co',
            // ]);

            // array_push($recipients, [
            //     'name'=> 'Cristian Rodriguez',
            //     'email'=> 'cristhian.rodriguez@bullmarketing.com.co'
            // ]);
        }elseif ($gestion->presupuesto->margen_proy < 35 && $gestion->claro){
            $admin_id = 10;

            array_push($recipients, [
                'name'=> 'Sebastian Beltran',
                'email'=> 'sebastian.beltran@bullmarketing.com.co'
            ]);
        }

        if ($gestion->presupuesto->margen_proy < 35){
            $recipient = User::select('name', 'email')->find($admin_id);
            array_push($recipients, [
                'name'=> $recipient->name,
                'email'=> $recipient->email
            ]);
        }

        array_push($recipients, [
            'name'=> $user->name,
            'email'=> $user->email
        ]);

        // array_push($recipients, [
        //     'name'=> 'Líder producción',
        //     'email'=> 'Armando.Espinosa@bullmarketing.com.co'
        // ]);

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function presupuestoRechazado($user, $gestion, $justificacion, $cod_cc = null){
        $recipients = [];
        $subject = "PRESUPUESTO ".$gestion->nom_proyecto_cot." RECHAZADO";
        $body = "El presupuesto del proyecto: <b>".$gestion->nom_proyecto_cot."</b> ha sido <b>RECHAZADO.</b>";

        // COMPRAS - Alejo / CLARO JHONY
        if ($gestion->presupuesto->margen_proy > 35 && (!$gestion->claro)){
            $admin_id = 30;
        }elseif ($gestion->presupuesto->margen_proy > 35 && $gestion->claro){
            $admin_id = 36;
        }elseif ($gestion->presupuesto->margen_proy < 35 && !($gestion->claro)){
            $admin_id = 8;

            // array_push($recipients, [
            //     'name'=> 'Adriana Trujillo',
            //     'email'=> 'adriana.trujillo@bullmarketing.com.co'
            // ]);

            // array_push($recipients, [
            //     'name'=> 'Cristian Rodriguez',
            //     'email'=> 'cristhian.rodriguez@bullmarketing.com.co'
            // ]);
        }elseif ($gestion->presupuesto->margen_proy < 35 && $gestion->claro){
            $admin_id = 10;

            array_push($recipients, [
                'name'=> 'Sebastian Beltran',
                'email'=> 'sebastian.beltran@bullmarketing.com.co'
            ]);
        }

        $recipient = User::select('name', 'email')->find($admin_id);
        array_push($recipients, [
            'name'=> $recipient->name,
            'email'=> $recipient->email
        ]);

        array_push($recipients, [
            'name'=> $user->name,
            'email'=> $user->email
        ]);

        if ($justificacion){
            $body .= "<br>El equipo de controller ha realizado las siguientes observaciones: {$justificacion}.";
        }

        $altBody = "Se ha rechazado el presupuesto: ".$gestion->nom_proyecto_cot;
        $cc = $user->asistente;

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    /*
        * NOTIFICACIONES ORDENES DE TRABAJO NATURALES
    */
    public function ocNaturalSolicitudAprobacion($orden)
    {
        $productor = $orden->naturalInfo->productor;
        $tercero = $orden->naturalInfo->tercero;
        $lideres = \App\Models\User::where('rol', 6)->get(['name', 'email']);
        $recipients = $lideres->map(fn ($lider) => [
            'name' => $lider->name,
            'email' => $lider->email,
        ])->all();
        $nombre = e(trim(($tercero->nombre ?? '') . ' ' . ($tercero->apellido ?? '')));
        $body = '<p>El productor <b>' . e($productor->name) . '</b> ha creado la orden de compra natural #' . $orden->id
            . ' para <b>' . $nombre . '</b> y solicita su aprobación.</p>';
        $body .= '<p>Ingresa a BullCRM para revisar la orden y aprobarla o rechazarla.</p>';

        return $this->sendMail('OC natural #' . $orden->id . ' pendiente de aprobación', $body,
            'Solicitud de aprobación de OC natural #' . $orden->id, null, $recipients);
    }

    public function ocNaturalAprobada($orden)
    {
        $productor = $orden->naturalInfo->productor;
        $codigo = e($orden->cod_oc ?? $orden->id);
        $body = '<p>La orden de compra natural <b>' . $codigo . '</b> ha sido <b>APROBADA</b>.</p>'
            . '<p>Se adjunta la orden de compra en PDF.</p>';

        return $this->sendMail('OC natural ' . ($orden->cod_oc ?? $orden->id) . ' aprobada', $body,
            'Orden de compra aprobada', null, [['name' => $productor->name, 'email' => $productor->email]], [],
            $orden->archivo_orden_helisa);
    }

    public function ocNaturalEnviarContrato($orden)
    {
        $tercero = $orden->naturalInfo->tercero;
        if (!$tercero || !$tercero->correo) {
            return false;
        }

        $url = route('consulta-terceros') . '?' . http_build_query(['orden' => $orden->id]);
        $body = '<p>Tu orden de compra natural ha sido aprobada. Revisa tus datos, lee el contrato y fírmalo en el portal.</p>'
            . '<p><a href="' . e($url) . '">Consultar y firmar contrato</a></p>';

        return $this->sendMail('Contrato pendiente de firma · OC ' . ($orden->cod_oc ?? $orden->id), $body,
            'Ingresa para firmar el contrato: ' . $url, null,
            [['name' => $tercero->nombre, 'email' => $tercero->correo]]);
    }

    public function ocNaturalRechazada($orden)
    {
        $productor = $orden->naturalInfo->productor;
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>La orden de compra natural <b>' . e($codigo) . '</b> ha sido <b>RECHAZADA</b>.</p>'
            . '<p>Justificación del líder de producción: ' . e($orden->justificacion_rechazo) . '</p>';

        return $this->sendMail('OC natural ' . $codigo . ' rechazada', $body,
            'Orden de compra rechazada. Justificación: ' . $orden->justificacion_rechazo, null,
            [['name' => $productor->name, 'email' => $productor->email]]);
    }

    public function ocNaturalCuentaCobroRevisionProduccion($orden)
    {
        $lideres = \App\Models\User::where('rol', 6)->get(['name', 'email']);
        $recipients = $lideres->map(fn ($lider) => [
            'name' => $lider->name,
            'email' => $lider->email,
        ])->all();
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>Controller aprobó la cuenta de cobro y las evidencias de la OC natural <b>' . e($codigo)
            . '</b>.</p><p>Ingresa a BullCRM para revisar la información y aprobarla o rechazarla.</p>';

        return $this->sendMail('Cuenta de cobro pendiente de aprobación · OC ' . $codigo, $body,
            'Cuenta de cobro de la OC ' . $codigo . ' pendiente de revisión de producción.', null, $recipients);
    }

    public function ocNaturalSolicitarEvidencias($orden)
    {
        $tercero = $orden->naturalInfo->tercero;
        if (!$tercero || !$tercero->correo) {
            return false;
        }

        $url = route('consulta-terceros') . '?' . http_build_query(['orden' => $orden->id]);
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>El productor confirmó la información de la cuenta de cobro de la OC <b>' . e($codigo)
            . '</b>. Por favor adjunta las evidencias del trabajo realizado.</p>'
            . '<p><a href="' . e($url) . '">Adjuntar evidencias</a></p>';

        return $this->sendMail('Solicitud de evidencias · OC ' . $codigo, $body,
            'Adjunta las evidencias en: ' . $url, null,
            [['name' => $tercero->nombre, 'email' => $tercero->correo]]);
    }

    public function ocNaturalFirmada($orden){
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN BULLCRM - ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." FIRMADA";
        $body =
        "<p>
            La orden de trabajo de <b>".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido."</b> ha sido <b>FIRMADA.</b> <br>
            Revisa el real ejecutado y confirma que la información esté correctamente diligenciada.
        </p>";

        if ($orden->naturalInfo->contrato) {
            $body .= '<p><a href="' . e($orden->naturalInfo->contrato) . '">Ver contrato firmado</a></p>';
        }

        array_push($recipients, [
            'name'=> $orden->naturalInfo->productor->name,
            'email'=> $orden->naturalInfo->productor->email
        ]);

        array_push($cc, ...$this->produccion);

        $altBody = "ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." FIRMADA.";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function ocNaturalEvidenciasEnviadas($orden){
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN BULLCRM - EVIDENCIAS ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." ENVIADAS";
        $body =
        "<p>
            Las evidencias de la orden de trabajo de <b>".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido."</b> han sido <b>ENVIADAS.</b><br>
            Revisa y confirma que la información esté correctamente diligenciada.
        </p>";

        array_push($recipients, [
            'name'=> $orden->naturalInfo->productor->name,
            'email'=> $orden->naturalInfo->productor->email
        ]);

        array_push($cc, ...$this->produccion);

        $altBody = "EVIDENCIAS ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." ENVIADAS";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function actualizacionControllerPresupuesto($presupuesto)
    {
        $recipients = $this->controller; // Lista de contactos definida en tu Trait
        $cc = [];

        $subject = "NOTIFICACIÓN BULLCRM - PRESUPUESTO PROYECTO #" . $presupuesto->cod_cc . " ACTUALIZADO / MODIFICADO";

        $body = "
        <p>
            El presupuesto del proyecto <b>#" . $presupuesto->cod_cc . "</b> ha sido <b>MODIFICADO / ACTUALIZADO</b>. <br>
            Fue aprobado por: <b>" . (auth()->user()->name ?? 'Usuario del Sistema') . "</b>.<br><br>
            Por favor ingresa a la plataforma para revisar el detalle de las modificaciones.
        </p>";

        $altBody = "PRESUPUESTO #" . $presupuesto->cod_cc . " ACTUALIZADO / MODIFICADO.";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function ocNaturalEvidenciasRechazadas($orden){
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN BULLCRM - EVIDENCIAS ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." RECHAZADAS";
        $body =
        "<p>
            Las evidencias de la orden de trabajo de <b>".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido."</b> han sido <b>RECHAZADAS.</b> por el equipo Controller<br>
            Notifica al tercero que debe adjuntar nuevamente las evidencias de la orden de trabajo.
        </p>";

        array_push($recipients, [
            'name'=> $orden->naturalInfo->productor->name,
            'email'=> $orden->naturalInfo->productor->email
        ]);

        array_push($cc, ...$this->produccion);

        $altBody = "EVIDENCIAS ORDEN DE TRABAJO ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." RECHAZADAS";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function ocNaturalRevisionController($orden){
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN BULLCRM - TIENES UNA ORDEN DE COMPRA DE ".$orden->naturalInfo->productor->name." POR REVISAR";
        $body =
        "<p>
            La orden de compra del tercero <b>".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido."</b> ha sido validada por el productor: ".$orden->naturalInfo->productor->name."<br>
            Revisa y confirma que la información esté correctamente diligenciada.
        </p>";


        array_push($recipients, ...$this->controller);

        $altBody = "ORDEN DE COMPRA ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." POR REVISAR";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function ocNaturalCuentaCobroAContabilidad($orden)
    {
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>El líder de producción aprobó la cuenta de cobro de la OC natural <b>' . e($codigo)
            . '</b>.</p><p>Contabilidad, por favor revisa la cuenta de cobro adjunta y continúa con su causación.</p>';

        return $this->sendMail('Cuenta de cobro aprobada · OC ' . $codigo, $body,
            'Cuenta de cobro aprobada por producción.', null, $this->contabilidad, [], $orden->archivo_cuenta_cobro);
    }

    public function ocNaturalRevisionContabilidad($orden){
        $recipients = [];
        $cc = [];
        $subject = "NOTIFICACIÓN BULLCRM - TIENES UNA ORDEN DE COMPRA DE ".$orden->naturalInfo->productor->name." POR REVISAR";
        $body =
        "<p>
            La orden de compra del tercero <b>".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido."</b> ha sido validada por el equipo Controller.<br>
            Revisa y confirma que la información esté correctamente diligenciada.
        </p>";

        array_push($recipients, ...$this->contabilidad);

        $altBody = "ORDEN DE COMPRA ".$orden->naturalInfo->tercero->nombre." ".$orden->naturalInfo->tercero->apellido." POR REVISAR";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    public function ocNaturalRevisionTesoreria($orden){
        $recipients = [];
        $cc = [];
        
        // Obtener los datos de forma segura
        $productorNombre = $orden->naturalInfo?->productor?->name ?? 'PRODUCTOR DESCONOCIDO';
        $terceroNombre = $orden->naturalInfo?->tercero?->nombre ?? '';
        $terceroApellido = $orden->naturalInfo?->tercero?->apellido ?? '';
        $terceroCompleto = trim("$terceroNombre $terceroApellido") ?: 'TERCERO DESCONOCIDO';

        $subject = "NOTIFICACIÓN BULLCRM - TIENES UNA ORDEN DE COMPRA DE ".$productorNombre." POR REVISAR";
        $body =
        "<p>
            La orden de compra del tercero <b>".$terceroCompleto."</b> ha sido causada por contabilidad.<br>
            Revisa y confirma que la información esté correctamente diligenciada.
        </p>";

        array_push($recipients, ...$this->tesoreria);

        $altBody = "ORDEN DE COMPRA ".$terceroCompleto." POR REVISAR";

        $this->sendMail($subject, $body, $altBody, null, $recipients, $cc);
    }

    /** Configure every notification from Laravel's cached mail settings. */
    private function notificationEmail($email)
    {
        if (strcasecmp((string) $email, 'crm.paula.garnica@bullmarketing.com.co') === 0) {
            return 'Paula.Garnica@bullmarketing.com.co';
        }

        return $email;
    }

    protected function configureSmtp(PHPMailer $mail)
    {
        $smtp = config('mail.mailers.smtp');
        $mail->isSMTP();
        $mail->Host = $smtp['host'];
        $mail->Port = (int) $smtp['port'];
        $mail->SMTPAuth = filter_var($smtp['smtp_auth'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $mail->AuthType = $smtp['auth_mode'] ?? 'LOGIN';
        $mail->Username = $smtp['username'] ?? '';
        $mail->Password = $smtp['password'] ?? '';
        $mail->Timeout = (int) ($smtp['timeout'] ?? 30);
        $mail->CharSet = 'UTF-8';

        $encryption = $smtp['encryption'] ?? null;
        $mail->SMTPSecure = $encryption === 'tls'
            ? PHPMailer::ENCRYPTION_STARTTLS
            : ($encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : '');
        $mail->SMTPAutoTLS = !empty($encryption);
        $mail->setFrom(
            config('mail.from.address') ?: $mail->Username,
            config('mail.from.name', 'BullMarketing')
        );
    }

    public function sendMail($subject, $body, $altBody = null, $params = null, $recipients = [], $cc = [], $attachment = null)
    {
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);

        try {
            $this->configureSmtp($mail);

            /* Destinatarios principales */
            if (is_iterable($recipients)) {
                foreach ($recipients as $recipient) {
                    if (is_array($recipient) && isset($recipient['email'])) {
                        $mail->addAddress($this->notificationEmail($recipient['email']), $recipient['name'] ?? '');
                    }
                }
            }

            /* Copias (CC) */
            if (is_iterable($cc)) {
                foreach ($cc as $copiados) {
                    if (is_array($copiados) && isset($copiados['email'])) {
                        $mail->addCC($this->notificationEmail($copiados['email']), $copiados['name'] ?? '');
                    }
                }
            }

            /* Archivos adjuntos */
            if ($attachment) {
                $archivo_pago = preg_replace('#^public/#', '', $attachment);
                $mail->addAttachment(\Illuminate\Support\Facades\Storage::disk('public')->path($archivo_pago));
            }

            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body    = view('mails.presupuestos', ['body' => $body, 'recipients' => $recipients])->render();
            $mail->AltBody = $altBody;

            $mail->send();
            return true;
        } catch (Exception $e) {
            \Log::error("Error al enviar correo: {$mail->ErrorInfo}");
            return false;
        }
    }
    /* *** */

    /* ORDENES COMPRA */
    public function ocJuridicaSolicitudAprobacion($orden)
    {
        $lideres = \App\Models\User::where('rol', 6)->get(['name', 'email']);
        $recipients = $lideres->map(fn ($lider) => [
            'name' => $lider->name,
            'email' => $lider->email,
        ])->all();
        $productor = $orden->presupuesto_resuelto?->productor_info?->name ?? 'Productor';
        $body = '<p><b>' . e($productor) . '</b> envió la OC jurídica #' . $orden->id
            . ' para aprobación.</p><p>Ingresa a BullCRM para revisar la cotización y la orden.</p>';

        return $this->sendMail('OC jurídica pendiente de aprobación · #' . $orden->id, $body,
            'Solicitud de aprobación de OC jurídica #' . $orden->id, null, $recipients);
    }

    public function ocJuridicaRechazada($orden, $esGr = false)
    {
        $productor = $orden->presupuesto_resuelto?->productor_info;
        if (!$productor) {
            return false;
        }
        $tipo = $esGr ? 'GR' : 'OC jurídica';
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>Se rechazó ' . $tipo . ' de la orden <b>' . e($codigo) . '</b>.</p>'
            . '<p>Justificación: ' . e($orden->justificacion_rechazo) . '</p>';

        return $this->sendMail($tipo . ' rechazado · OC ' . $codigo, $body,
            'Justificación: ' . $orden->justificacion_rechazo, null,
            [['name' => $productor->name, 'email' => $productor->email]]);
    }

    public function ocJuridicaGrAContabilidad($orden)
    {
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>El líder de producción aprobó el GR de la OC jurídica <b>' . e($codigo) . '</b>.</p>'
            . '<p>Contabilidad, revisa el GR adjunto para continuar con la causación.</p>';

        return $this->sendMail('GR aprobado · OC jurídica ' . $codigo, $body,
            'GR aprobado por producción.', null, $this->contabilidad, [], $orden->archivo_gr);
    }

    public function ocJuridicaGrRevisionProduccion($orden)
    {
        $lideres = \App\Models\User::where('rol', 6)->get(['name', 'email']);
        $recipients = $lideres->map(fn ($lider) => [
            'name' => $lider->name,
            'email' => $lider->email,
        ])->all();
        $codigo = $orden->cod_oc ?? $orden->id;
        $body = '<p>Se generó el GR de la OC jurídica <b>' . e($codigo)
            . '</b>. Ingresa a BullCRM para revisar la remisión y aprobar el GR.</p>';

        return $this->sendMail('GR pendiente de aprobación · OC jurídica ' . $codigo, $body,
            'GR pendiente de aprobación.', null, $recipients);
    }

    public function mailOrdenAprobada($orden){
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        try{
            $this->configureSmtp($mail);
            /* COMPRAS */
                $mail->addAddress('Compras@bullmarketing.com.co', 'Luz Melo');
            /* *** */

            /* LD PRODUCCION, PROVEEDOR, COMERCIAL */
                $mail->addAddress($this->notificationEmail($orden->presupuesto->gestion->comercial->email), $orden->presupuesto->gestion->comercial->name);
                $mail->addAddress($this->notificationEmail($orden->presupuesto->productor_info->email), $orden->presupuesto->productor_info->name);
                // $mail->addCC('Armando.Espinosa@bullmarketing.com.co');
                // $mail->addCC('cristhian.rodriguez@bullmarketing.com.co');
                $mail->addCC('nicol.riano@bullmarketing.com.co');
                $mail->addCC('katherine.galvis@bullmarketing.com.co');
                $mail->addCC($orden->proveedor->correo, $orden->proveedor->contacto);
            /* *** */

            /* CONTABILIDAD */
                if ($orden->proveedor->anticipo > 0){
                    $mail->addCC('contadores@bullmarketing.com.co');
                    $mail->addCC('tesoreria@bullmarketing.com.co');
                    // $mail->addCC('cristhian.rodriguez@bullmarketing.com.co');
                    $mail->addCC('nicol.riano@bullmarketing.com.co');
                    $mail->addCC('katherine.galvis@bullmarketing.com.co');
                }
            /* *** */

            $archivo_orden_helisa = str_replace('public/', '', $orden->archivo_orden_helisa);
            $mail->addAttachment("storage/{$archivo_orden_helisa}", "OC_".$orden->proveedor->tercero.".pdf");

            //Content
            $mail->isHTML(true);
            // $mail->Subject = "IGNORAR, PRUEBAS CRM";
            $mail->Subject = "OC: ".$orden->cod_oc." ".$orden->proveedor->tercero;
            $mail->Body    = view('mails.ordenAprobada', ['orden' => $orden]);
            $mail->AltBody = "Se ha generado la orden de compra: {$orden->cod_oc} para el proveedor {$orden->proveedor->tercero}";

            $mail->send();
        } catch (Exception $e) {
            return redirect()->back()->withErrors("Error: {$mail->ErrorInfo}")->withInput();
        }
    }

    public function mailGrGenerado($orden){
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        try{
            $this->configureSmtp($mail);
            /* COMPRAS */
                $mail->addAddress('Compras@bullmarketing.com.co', 'Luz Melo');
            /* *** */

            /* LD PRODUCCION & PROVEEDOR */
                $mail->addAddress($this->notificationEmail($orden->presupuesto->gestion->comercial->email), $orden->presupuesto->gestion->comercial->name);
                $mail->addAddress($this->notificationEmail($orden->presupuesto->productor_info->email), $orden->presupuesto->productor_info->name);
                // $mail->addCC('Armando.Espinosa@bullmarketing.com.co');
                // $mail->addCC('cristhian.rodriguez@bullmarketing.com.co');
                $mail->addCC('nicol.riano@bullmarketing.com.co');
                $mail->addCC('katherine.galvis@bullmarketing.com.co');

                $mail->addCC($orden->proveedor->correo, $orden->proveedor->contacto);
            /* *** */

            $archivo_orden_helisa = str_replace('public/', '', $orden->archivo_orden_helisa);
            $archivo_remision = str_replace('public/', '', $orden->archivo_remision);
            $mail->addAttachment("storage/{$archivo_orden_helisa}", "OC_".$orden->proveedor->tercero.".pdf");
            $mail->addAttachment("storage/{$archivo_remision}", "REMISION_".$orden->proveedor->tercero.".pdf");

            //Content
            $mail->isHTML(true);
            // $mail->Subject = "IGNORAR, PRUEBAS CRM";
            $mail->Subject = "OC: ".$orden->cod_oc." ".$orden->proveedor->tercero;
            $mail->Body    = view('mails.grGenerado', ['orden' => $orden]);
            $mail->AltBody = "Se ha asignado el GR: {$orden->gr} para la orden de compra {$orden->cod_oc}";

            $mail->send();
        } catch (Exception $e) {
            return redirect()->back()->withErrors("Error: {$mail->ErrorInfo}")->withInput();
        }
    }

    public function mailOrdenAnulada($orden){
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        try{
            $this->configureSmtp($mail);
            /* COMPRAS */
                $mail->addAddress('Compras@bullmarketing.com.co', 'Luz Melo');
            /* *** */

            /* LD PRODUCCION & PROVEEDOR */
                $mail->addAddress($this->notificationEmail($orden->presupuesto->gestion->comercial->email), $orden->presupuesto->gestion->comercial->name);
                $mail->addAddress($this->notificationEmail($orden->presupuesto->productor_info->email), $orden->presupuesto->productor_info->name);
                // $mail->addCC('Armando.Espinosa@bullmarketing.com.co');
                // $mail->addCC('cristhian.rodriguez@bullmarketing.com.co');
                $mail->addCC('nicol.riano@bullmarketing.com.co');
                $mail->addCC('katherine.galvis@bullmarketing.com.co');
            /* *** */

            $archivo_orden_helisa = str_replace('public/', '', $orden->archivo_orden_helisa);
            $archivo_remision = str_replace('public/', '', $orden->archivo_remision);
            $mail->addAttachment("storage/{$archivo_orden_helisa}", "OC_".$orden->proveedor->tercero.".pdf");
            $mail->addAttachment("storage/{$archivo_remision}", "REMISION_".$orden->proveedor->tercero.".pdf");

            //Content
            $mail->isHTML(true);
            // $mail->Subject = "IGNORAR, PRUEBAS CRM";
            $mail->Subject = "OC: ".$orden->cod_oc." ".$orden->proveedor->tercero;
            $mail->Body    = view('mails.ordenAnulada', ['orden' => $orden]);
            $mail->AltBody = "Se ha anulado la roden de compra {$orden->cod_oc}";

            $mail->send();
        } catch (Exception $e) {
            return redirect()->back()->withErrors("Error: {$mail->ErrorInfo}")->withInput();
        }
    }

    public function mailAnticipoPagado($orden, $observaciones){
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        try{
            $this->configureSmtp($mail);
            /* COMPRAS */
                $mail->addAddress('Compras@bullmarketing.com.co', 'Compras');
            /* *** */

            /* LD PRODUCCION, PROVEEDOR & PRODUCTOR*/
                $mail->addAddress($this->notificationEmail($orden->presupuesto->gestion->comercial->email), $orden->presupuesto->gestion->comercial->name);
                $mail->addAddress($this->notificationEmail($orden->presupuesto->productor_info->email), $orden->presupuesto->productor_info->name);
                // $mail->addCC('Armando.Espinosa@bullmarketing.com.co');
                // $mail->addCC('cristhian.rodriguez@bullmarketing.com.co');
                $mail->addCC('nicol.riano@bullmarketing.com.co');
                $mail->addCC('katherine.galvis@bullmarketing.com.co');
                $mail->addCC($orden->proveedor->correo, $orden->proveedor->contacto);
            /* *** */

            /* CONTABILIDAD */
                $mail->addCC('contadores@bullmarketing.com.co');
                $mail->addCC('tesoreria@bullmarketing.com.co');
            /* *** */

            $archivo_pago = str_replace('public/', '', $orden->archivo_comprobante_pago);
            $mail->addAttachment("storage/{$archivo_pago}", "COMPROBANTE_PAGO_ANTICIPO $orden->cod_oc".$orden->proveedor->tercero.".pdf");

            //Content
            $mail->isHTML(true);
            // $mail->Subject = "IGNORAR, PRUEBAS CRM";
            $mail->Subject = "OC: ".$orden->cod_oc." ".$orden->proveedor->tercero;
            $mail->Body    = view('mails.anticipoPagado', ['orden' => $orden, 'observaciones' => $observaciones]);
            $mail->AltBody = "Se ha generado el pago del anticipo de la orden: {$orden->cod_oc} para el proveedor {$orden->proveedor->tercero}";

            $mail->send();
        } catch (Exception $e) {
            return redirect()->back()->withErrors("Error: {$mail->ErrorInfo}")->withInput();
        }
    }
}
