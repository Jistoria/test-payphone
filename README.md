# 💳 PayPhone - Aplicación de Prueba de Pagos# 🛒 PayPhone - Aplicación de Prueba de Pagos

# test

Aplicación web completa para integración con la pasarela de pago **PayPhone**. Incluye formulario de pago, procesamiento de transacciones, confirmación y sistema de logs.Aplicación web sencilla para realizar pruebas de integración con la pasarela de pago **PayPhone**. Desarrollada en PHP puro, permite ejecutar transacciones en modo prueba y recibir respuestas del API.



![PayPhone](https://img.shields.io/badge/PayPhone-Payment%20Gateway-orange)## 📋 Características

![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)

![Status](https://img.shields.io/badge/Status-Production%20Ready-green)- ✅ Interfaz web intuitiva para realizar pagos de prueba

- ✅ Integración completa con el API de PayPhone

## ✨ Características- ✅ Sistema de logs para tracking de transacciones

- ✅ Manejo de respuestas y estados de pago

- ✅ Interfaz web profesional y responsive- ✅ Configuración mediante variables de entorno (.env)

- ✅ Formulario de pago completo con validación- ✅ Modo sandbox/prueba incluido

- ✅ Integración completa con PayPhone API- ✅ Visualización de logs y transacciones

- ✅ Sistema de logs y historial de transacciones

- ✅ Confirmación de pagos en tiempo real## 🚀 Requisitos Previos

- ✅ Manejo de estados (Aprobado/Pendiente/Cancelado)

- ✅ Variables de entorno para configuración seguraAntes de comenzar, asegúrate de tener:

- ✅ Diseño moderno con CSS personalizado

1. **PHP 7.4 o superior** con las siguientes extensiones:

## 📁 Estructura del Proyecto   - curl

   - json

```   - mbstring

payphone/

├── home.html              # Página principal con formulario2. **Servidor web** (Apache, Nginx, o el servidor integrado de PHP)

├── prepare.php            # Prepara y envía solicitud a PayPhone

├── process_payment.php    # Recibe respuesta y confirma el pago3. **Cuenta de desarrollador en PayPhone**

├── logs.php              # Historial de transacciones   - Regístrate en: https://payphone.app/

├── config.php            # Configuración y carga de variables   - Accede al panel de desarrolladores

├── styles.css            # Estilos de la aplicación   - Crea una aplicación y obtén tu token

├── .env                  # Variables de entorno (configuración)

├── .env.example          # Plantilla de configuración## 📥 Instalación

├── logs/                 # Directorio de logs (se crea automáticamente)

│   └── transaction_*.json### 1. Clonar o descargar el proyecto

└── README.md             # Este archivo

``````bash

cd /home/jcanizares/Escritorio/payphone

## 🚀 Instalación y Configuración```



### 1. Requisitos Previos### 2. Configurar el archivo .env



- **PHP 7.4 o superior**El proyecto ya incluye un archivo `.env` que debes configurar con tus credenciales:

- **Extensión cURL** habilitada

- **Cuenta en PayPhone** (https://payphone.app/)```bash

# Edita el archivo .env con tu editor favorito

### 2. Configurar Variables de Entornonano .env

```

Edita el archivo `.env` con tus credenciales:

Configura tu token de PayPhone:

```env

PAYPHONE_TOKEN=tu_token_aqui```env

PAYPHONE_STOREID=tu_store_id_aquiPAYPHONE_TOKEN=tu_token_aqui

PAYPHONE_RESPONSE_URL=http://localhost:8000/process_payment.phpPAYPHONE_ENVIRONMENT=test

```PAYPHONE_API_URL=https://pay.payphonetodoesposible.com/api

APP_URL=http://localhost

#### ¿Dónde obtener las credenciales?```



1. Inicia sesión en https://dev.payphone.app/### 3. Obtener tu Token de PayPhone

2. Ve a tu aplicación

3. Click en **"Credenciales"**1. Inicia sesión en https://dev.payphone.app/

4. Copia:2. Ve a **"Configuración"** → **"Aplicaciones"**

   - **Token** (Identificador)3. Crea una nueva aplicación o selecciona una existente

   - **Store ID** (ID de la aplicación en la parte superior)4. Configura los siguientes datos:

   - **Nombre**: test (o el que prefieras)

### 3. Agregar Probadores (Modo Prueba)   - **Plataforma**: PHP

   - **Tipo**: Web

Si tu aplicación está en modo **"Prueba"**:   - **Dominio web**: http://localhost

   - **URL de respuesta**: http://localhost/response.php

1. Ve a **"Probadores"** en el menú lateral   - **Categoría**: Alimentos y Bebidas (o la que corresponda)

2. Click en **"+ Agregar"**5. Copia el **Token** generado

3. Ingresa el email del probador6. Pégalo en el archivo `.env` como valor de `PAYPHONE_TOKEN`

4. Acepta la invitación desde el email

### 4. Permisos de escritura

**Alternativa:** Cambia el toggle a modo **"Producción"** para evitar restricciones de probadores.

Asegúrate de que el directorio tenga permisos de escritura para crear logs:

### 4. Iniciar el Servidor

```bash

```bashchmod -R 755 /home/jcanizares/Escritorio/payphone

cd /home/jcanizares/Escritorio/payphone```

php -S localhost:8000

```## 🔧 Uso



### 5. Abrir en el Navegador### Opción 1: Servidor PHP integrado (recomendado para pruebas)



``````bash

http://localhost:8000/home.htmlcd /home/jcanizares/Escritorio/payphone

```php -S localhost:8000

```

## 📖 Uso de la Aplicación

Luego abre tu navegador en: http://localhost:8000

### Flujo de Pago

### Opción 2: Con Apache/Nginx

1. **Formulario de Pago** (`home.html`)

   - El usuario completa sus datosConfigura un virtual host apuntando al directorio del proyecto:

   - Ingresa el monto a pagar

   - Click en "Proceder al Pago"```apache

<VirtualHost *:80>

2. **Preparación** (`prepare.php`)    ServerName payphone.local

   - Valida los datos del formulario    DocumentRoot /home/jcanizares/Escritorio/payphone

   - Calcula impuestos automáticamente    <Directory /home/jcanizares/Escritorio/payphone>

   - Envía solicitud al API de PayPhone        AllowOverride All

   - Muestra botón de redirección        Require all granted

    </Directory>

3. **Pago en PayPhone**</VirtualHost>

   - El usuario es redirigido a la plataforma de PayPhone```

   - Completa el pago con tarjeta o cuenta PayPhone

Recuerda agregar `payphone.local` a tu archivo `/etc/hosts`:

4. **Confirmación** (`process_payment.php`)```

   - PayPhone redirige de vuelta con los parámetros127.0.0.1 payphone.local

   - La aplicación confirma la transacción```

   - Muestra el resultado (Aprobado/Cancelado/Pendiente)

## 📱 Flujo de Prueba

5. **Historial** (`logs.php`)

   - Ver todas las transacciones### 1. Realizar una transacción

   - Detalles completos de cada pago

   - Estadísticas generales1. Abre `index.php` en tu navegador

2. Completa el formulario con datos de prueba:

## 🔧 Archivos Principales   - **Nombre**: Tu nombre

   - **Email**: tu@email.com

### `home.html`   - **Teléfono**: 0999999999

Página principal con formulario de pago. Incluye:   - **Monto**: $11.20 (ya configurado)

- Validación de campos en tiempo real3. Haz clic en **"Proceder al Pago con PayPhone"**

- Cálculo automático de IVA

- Interfaz responsive y atractiva### 2. Proceso de pago



### `prepare.php`- Serás redirigido al checkout de PayPhone

Procesa el formulario y prepara el pago:- En modo prueba, podrás usar tarjetas de prueba

- Valida datos del cliente- Completa el pago o cancela según necesites

- Calcula impuestos (12% IVA)

- Genera ID único de transacción### 3. Recibir la respuesta

- Envía solicitud al endpoint `/api/button/Prepare`

- Guarda log de la solicitud- Después del pago, serás redirigido automáticamente a `response.php`

- Verás el estado de la transacción y todos los detalles

### `process_payment.php`- La respuesta incluye:

Recibe la respuesta de PayPhone:  - ✅ Estado del pago (Aprobado/Rechazado/Pendiente)

- Obtiene parámetros del callback  - 🔖 ID de transacción de PayPhone

- Confirma el pago con `/api/button/V2/Confirm`  - 🔖 ID de tu transacción

- Interpreta códigos de estado:  - 📋 Detalles completos de la respuesta

  - **3** = Aprobado ✅

  - **2** = Cancelado ❌### 4. Ver logs

  - **1** = Pendiente ⏳

- Muestra resultado al usuario- Accede a `view_logs.php` para ver todas las transacciones

- Guarda log de confirmación- Puedes ver los detalles completos de cada transacción

- Los logs se guardan en el directorio `/logs`

### `logs.php`

Visualizador de transacciones:## 📁 Estructura del Proyecto

- Lista todas las transacciones

- Muestra estadísticas```

- Permite ver detalles JSON completospayphone/

- Opción de limpiar logs├── .env                      # Configuración de variables de entorno

├── .env.example             # Plantilla de configuración

### `config.php`├── .gitignore               # Archivos ignorados por Git

Gestión de configuración:├── config.php               # Carga de configuración

- Función `load_env()` - Carga variables del .env├── index.php                # Página principal con formulario

- Función `env_or_fail()` - Obtiene variables requeridas├── process_payment.php      # Procesamiento de pagos

- Función `normalize_token()` - Limpia el token├── response.php             # Página de respuesta de PayPhone

- Función `debug_env_loaded()` - Debug de variables├── view_logs.php            # Visualizador de logs

├── logs/                    # Directorio de logs (se crea automáticamente)

## 📊 Códigos de Estado de PayPhone│   ├── transaction_*.json   # Archivos de transacciones

│   ├── requests.log         # Log de solicitudes

| Código | Estado | Descripción |│   ├── responses.log        # Log de respuestas del API

|--------|--------|-------------|│   └── payment_responses.log # Log de respuestas de pago

| 3 | Aprobado | Pago exitoso y confirmado |└── README.md                # Este archivo

| 2 | Cancelado | Pago cancelado o rechazado |```

| 1 | Pendiente | En proceso de confirmación |

## 🔍 Descripción de Archivos

## 🎨 Personalización

### config.php

### Cambiar ColoresCarga las variables de entorno desde `.env` y valida la configuración.



Edita `styles.css`:### index.php

Página principal con un formulario para ingresar datos de la compra.

```css

:root {### process_payment.php

    --primary: #FF6B35;        /* Color principal */- Recibe datos del formulario

    --primary-dark: #E55A2B;   /* Color principal oscuro */- Prepara la solicitud al API de PayPhone

    --secondary: #4ECDC4;      /* Color secundario */- Envía la petición y maneja la respuesta

    --success: #27ae60;        /* Color éxito */- Guarda logs de la transacción

    --danger: #e74c3c;         /* Color error */- Redirige al checkout de PayPhone

}

```### response.php

- Recibe la respuesta de PayPhone después del pago

### Modificar Monto Mínimo- Muestra el estado de la transacción

- Actualiza los logs con el resultado

En `home.html`, línea 73:- Presenta información detallada al usuario



```html### view_logs.php

<input - Visualiza todas las transacciones registradas

    type="number" - Muestra detalles completos de cada transacción

    id="amount" - Permite limpiar logs

    min="1"          <!-- Cambiar aquí -->

    step="0.01"## 🧪 Tarjetas de Prueba

    value="10.00"

>En modo sandbox, puedes usar estas tarjetas de prueba (proporcionadas por PayPhone):

```

**Visa (Aprobada):**

### Cambiar Tasa de IVA- Número: 4111 1111 1111 1111

- CVV: 123

En `prepare.php`, línea 26:- Fecha: Cualquier fecha futura



```php**Mastercard (Rechazada):**

$tax = round($amount * 0.12, 2);  // 12% de IVA- Número: 5555 5555 5555 4444

```- CVV: 123

- Fecha: Cualquier fecha futura

## 🔒 Seguridad

## 📊 Estados de Pago

### Variables de Entorno

- ✅ Token nunca se expone en el frontendEl API de PayPhone devuelve los siguientes códigos de estado:

- ✅ Cargado desde archivo `.env`

- ✅ Validación antes de cada uso| Código | Estado | Descripción |

|--------|--------|-------------|

### Validaciones| 1 | Aprobado | Pago exitoso |

- ✅ Validación de datos en cliente (JavaScript)| 2 | Pendiente | En proceso de confirmación |

- ✅ Validación de datos en servidor (PHP)| 3 | Rechazado | Pago cancelado o rechazado |

- ✅ Sanitización de entradas

- ✅ Verificación de códigos HTTP## 🛠️ Troubleshooting



### Logs### Error: "PAYPHONE_TOKEN no configurado"

- ✅ No contienen información sensible de tarjetas- Asegúrate de haber configurado el token en el archivo `.env`

- ✅ Almacenados localmente en `/logs`- Verifica que el token sea correcto y esté activo en tu cuenta de PayPhone

- ✅ Formato JSON estructurado

### Error: "No se puede conectar con PayPhone"

## 🐛 Solución de Problemas- Verifica tu conexión a internet

- Comprueba que la URL del API sea correcta

### Error: "NO AUTORIZADO"- Revisa los logs en el directorio `/logs` para más detalles



**Causa:** Aplicación en modo Prueba sin probadores autorizados.### Los logs no se guardan

- Verifica que el directorio tenga permisos de escritura

**Solución:**- Ejecuta: `chmod -R 755 /home/jcanizares/Escritorio/payphone`

1. Agrega un probador en el panel de PayPhone

2. O cambia a modo "Producción"### La respuesta no llega a response.php

- Asegúrate de que `APP_URL` en `.env` apunte a tu servidor

### Error: "Faltan parámetros"- Verifica que la URL de respuesta esté configurada en tu aplicación de PayPhone



**Causa:** PayPhone no está redirigiendo correctamente.## 📚 Documentación Adicional



**Solución:**- **API PayPhone**: https://docs.payphone.app/

- Verifica que la URL de respuesta esté correcta en tu aplicación PayPhone:- **Panel de Desarrolladores**: https://dev.payphone.app/

  ```

  http://localhost:8000/process_payment.php## ⚠️ Notas Importantes

  ```

- Esta es una aplicación de **PRUEBA** únicamente

### Error: "Falta variable de entorno"- No usar en producción sin implementar medidas de seguridad adicionales

- Los logs pueden contener información sensible, asegúrate de proteger el directorio

**Causa:** El archivo `.env` no está configurado correctamente.- En producción, cambia `PAYPHONE_ENVIRONMENT` a `production`



**Solución:**## 🔐 Seguridad

1. Verifica que `.env` existe

2. Comprueba que las variables estén sin espacios:Para un entorno de producción, considera:

   ```env

   PAYPHONE_TOKEN=valor1. Validación de entrada más robusta

   ```2. Protección CSRF

   (no `PAYPHONE_TOKEN = valor`)3. Sanitización de datos

4. HTTPS obligatorio

### Los logs no se guardan5. Rate limiting

6. Ofuscación de información sensible en logs

**Solución:**7. Validación de firmas de PayPhone

```bash

chmod -R 755 /home/jcanizares/Escritorio/payphone## 📝 Licencia

```

Este proyecto es de código abierto y está disponible para fines educativos.

## 📱 Testing

## 🤝 Soporte

### Tarjetas de Prueba (Sandbox)

Para soporte técnico de PayPhone:

**Visa Aprobada:**- Email: soporte@payphone.app

- Número: `4111 1111 1111 1111`- Documentación: https://docs.payphone.app/

- CVV: `123`

- Fecha: Cualquier fecha futura---



**Mastercard Rechazada:****Desarrollado para pruebas de integración con PayPhone** 🚀

- Número: `5555 5555 5555 4444`
- CVV: `123`
- Fecha: Cualquier fecha futura

## 📚 Documentación Adicional

- **API PayPhone:** https://docs.payphone.app/
- **Panel Developer:** https://dev.payphone.app/
- **Soporte:** soporte@payphone.app

## 🎯 Características Adicionales Posibles

- [ ] Notificaciones por email
- [ ] Exportar transacciones a CSV
- [ ] Dashboard con gráficos
- [ ] Multi-idioma
- [ ] Webhooks para notificaciones automáticas
- [ ] Integración con base de datos

## 📄 Licencia

Este proyecto es de código abierto y está disponible para fines educativos y de prueba.

## 👨‍💻 Autor

Desarrollado como aplicación de prueba para integración con PayPhone.

---

**¡Listo para usar!** 🚀

Si tienes preguntas o encuentras problemas, revisa la sección de **Solución de Problemas** o consulta la documentación oficial de PayPhone.
