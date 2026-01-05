# 🔧 CAMBIOS IMPORTANTES - PayPhone Integration

## ⚠️ CORRECCIONES CRÍTICAS

### 1. Manejo de Montos en Centavos (v1.1.0)

#### Problema Anterior
El código enviaba montos como decimales (flotantes):
```json
{
  "amount": 22.4,
  "tax": 2.4
}
```

#### Error de PayPhone
```json
{
  "message": "Validaciones fallidas",
  "errorCode": 800,
  "errors": [
    {
      "message": "amount",
      "errorDescriptions": [
        "Input string '22.4' is not a valid integer.",
        "El Amount debe ser un entero entre 1 y 99999999"
      ]
    }
  ]
}
```

#### Solución v1.1.0
PayPhone **REQUIERE** que todos los montos sean **ENTEROS EN CENTAVOS**.

---

### 2. Validación de Tax y AmountWithTax (v1.2.0)

#### Problema
```json
{
  "message": "Validaciones fallidas",
  "errorCode": 800,
  "errors": [
    {
      "message": "AmountWithTax",
      "errorDescriptions": ["Si el campo AmountWithTax tiene valor entonces Tax debe tener un valor"]
    },
    {
      "message": "Tax",
      "errorDescriptions": ["Si el campo Tax tiene valor entonces AmountWithTax debe tener un valor"]
    }
  ]
}
```

#### Solución v1.2.0
PayPhone requiere que:
- Si `tax` > 0, entonces `amountWithTax` > 0
- Si `amountWithTax` > 0, entonces `tax` > 0
- O ambos deben ser 0

**Decisión:** Enviar todo en `amount` y dejar `tax` y `amountWithTax` en 0 para simplificar.

```php
$body = [
    "amount" => $totalAmountInCents,        // Total en centavos
    "amountWithoutTax" => $totalAmountInCents, // Todo el monto
    "amountWithTax" => 0,                   // No separamos
    "tax" => 0,                             // No separamos
    "service" => 0,
    "tip" => 0
];
```

## 📋 Payload Correcto Final

```json
{
  "amount": 1120,
  "amountWithoutTax": 1120,
  "amountWithTax": 0,
  "tax": 0,
  "service": 0,
  "tip": 0,
  "reference": "REF-12345",
  "currency": "USD",
  "clientTransactionId": "TXN-1234567890",
  "responseUrl": "http://localhost:8000/process_payment.php",
  "storeId": "tu-store-id"
}
```

## 🔄 Flujo Completo

1. **Usuario ingresa:** $10.00 (subtotal)
2. **JavaScript calcula:** $10.00 + 12% IVA = $11.20 (total)
3. **PHP convierte:** $11.20 × 100 = 1120 centavos
4. **Envía a PayPhone:** `amount: 1120`
5. **PayPhone procesa:** 1120 centavos = $11.20

#### Conversión Correcta:
```php
// Usuario ingresa: $10.00
$amount = 10.00;

// Convertir a centavos (multiplicar por 100)
$amountInCents = (int)round($amount * 100); // = 1000

// Calcular IVA (12%)
$taxInCents = (int)round($amountInCents * 0.12); // = 120

// Total
$totalAmountInCents = $amountInCents + $taxInCents; // = 1120
```

#### Payload Correcto:
```json
{
  "amount": 1120,
  "amountWithoutTax": 1000,
  "tax": 120,
  "service": 0,
  "tip": 0
}
```

## 📋 Tabla de Conversión

| Dólares | Centavos (Enviar a API) |
|---------|-------------------------|
| $1.00   | 100                     |
| $10.00  | 1000                    |
| $10.50  | 1050                    |
| $22.40  | 2240                    |
| $100.00 | 10000                   |

## 🔄 Archivos Modificados

### 1. `prepare.php`
```php
// ANTES (❌ INCORRECTO)
$amount = floatval($_POST['amount']);
$tax = round($amount * 0.12, 2);
$body = [
    "amount" => $amount,  // 10.00 - ERROR!
    "tax" => $tax,        // 1.20 - ERROR!
];

// DESPUÉS (✅ CORRECTO)
$amount = floatval($_POST['amount']);
$amountInCents = (int)round($amount * 100);  // 1000
$taxInCents = (int)round($amountInCents * 0.12);  // 120
$body = [
    "amount" => $amountInCents + $taxInCents,  // 1120
    "amountWithoutTax" => $amountInCents,      // 1000
    "tax" => $taxInCents,                      // 120
];
```

### 2. `process_payment.php`
```php
// Al mostrar el monto, convertir de centavos a dólares
$confirmData['amount'] // viene en centavos: 1120

// Mostrar:
number_format($confirmData['amount'] / 100, 2) // $11.20
```

### 3. `logs.php`
```php
// En estadísticas y detalles
$total += ($transaction['amount'] ?? 0) / 100; // Dividir entre 100
```

## ✅ Validación

### Antes del Cambio
```
❌ Error 800: "Input string '22.4' is not a valid integer"
```

### Después del Cambio
```
✅ HTTP 200: Pago procesado correctamente
✅ Redirección al checkout de PayPhone
✅ Confirmación exitosa
```

## 📝 Notas Adicionales

1. **SIEMPRE** multiplicar por 100 antes de enviar a PayPhone
2. **SIEMPRE** dividir entre 100 al mostrar al usuario
3. **USAR** `(int)round()` para asegurar enteros
4. **NO** enviar decimales en ningún campo de monto

## 🧪 Ejemplos de Uso

### Caso 1: Pago de $10.00
```php
Input del usuario: 10.00
Centavos: 1000
IVA (12%): 120
Total: 1120

API Request:
{
  "amount": 1120,
  "amountWithoutTax": 1000,
  "tax": 120
}

Display al usuario: $11.20
```

### Caso 2: Pago de $22.40
```php
Input del usuario: 22.40
Centavos: 2240
IVA (12%): 269 (redondeado)
Total: 2509

API Request:
{
  "amount": 2509,
  "amountWithoutTax": 2240,
  "tax": 269
}

Display al usuario: $25.09
```

## 🔍 Cómo Verificar

1. Abre los logs de transacciones
2. Ve el JSON completo
3. Verifica que los campos `amount`, `tax`, etc. sean **ENTEROS**
4. NO deben tener punto decimal

---

**Fecha de Corrección:** 4 de enero de 2026  
**Versión:** 1.1.0  
**Estado:** ✅ Funcionando correctamente
