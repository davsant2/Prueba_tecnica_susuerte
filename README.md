Susuerte – Tiquetes

Cómo correrlo

Necesitas PHP 8.1+ instalado. No hay más dependencias.

bash
Ejecutar:

php seed.php                      # crea la base de datos y carga 3 usuarios de prueba
php -S localhost:8000 index.php   # levanta el servidor


Abre http://localhost:8000 en el navegador y ya.


## Endpoints

**POST /api/tiquetes**
json
{ "usuario_id": 1, "monto": 5000 }
Verifica saldo, descuenta y crea el tiquete dentro de una transacción. Devuelve 201 si todo va bien, 400 si el JSON está mal, 404 si el usuario no existe, 422 si no tiene plata.

**GET /api/usuarios/{id}/tiquetes**
Lista los tiquetes de un usuario. 404 si el usuario no existe.

**GET /api/usuarios**
Lista todos los usuarios con su saldo actual.

---

## Pruebas rápidas con curl

```bash
# apuesta exitosa
curl -X POST http://localhost:8000/api/tiquetes \
  -H "Content-Type: application/json" \
  -d '{"usuario_id": 1, "monto": 5000}'

# saldo insuficiente
curl -X POST http://localhost:8000/api/tiquetes \
  -H "Content-Type: application/json" \
  -d '{"usuario_id": 3, "monto": 100}'

# ver tiquetes del usuario 1
curl http://localhost:8000/api/usuarios/1/tiquetes
```

---

## Decisiones que tomé

Usé PHP sin framework y SQLite. La razón es simple es porque quería que cualquiera pudiera clonarlo y correrlo con un solo comando sin tener que configurar MySQL ni instalar Composer. En producción claramente usaría otro motor, pero para una prueba esto es suficiente y lo hace más fácil de evaluar.

El router lo hice a mano en index.php. Son cuatro rutas, no tenía sentido traer un framework entero para eso.

Usé un singleton en Database.php para no abrir múltiples conexiones dentro del mismo request, y habilité PRAGMA foreign_keys = ON porque SQLite las trae desactivadas por defecto y necesitaba que las claves foráneas funcionaran.

La transacción en el endpoint de crear tiquete es lo más importante del sistema: si el UPDATE del saldo funciona pero el INSERT del tiquete falla por alguna razón, sin transacción el usuario perdería plata sin tener su comprobante. Con la transacción, o pasan las dos cosas o no pasa ninguna.

---

## Sobre la recursividad (Parte 1)

La función calcularPremioAcumulado recorre el árbol sin usar ningún bucle. El caso base es cuando llega a un array vacío, ahí retorna 0. Para el resto, toma el primer nodo, suma su monto, y hace dos llamadas recursivas: una sobre los hijos de ese nodo y otra sobre los hermanos restantes. Sin loops, solo llamadas a sí misma.

El riesgo con recursión profunda es que PHP tiene un límite en el call stack. Si el árbol tiene cientos de niveles anidados puede explotar con un error de "maximum nesting level". Para eso la solución sería simular la recursión con una pila explícita (SplStack) y un while, pero para los casos normales de esta prueba no hace falta.

---

## Idempotencia (Parte 6)

Agregué soporte para un header Idempotency-Key en el endpoint de crear tiquetes. El problema que resuelve: si un usuario apuesta desde el celular con mala señal y el request se cae a la mitad, la app puede reintentar automáticamente. Sin idempotencia, ese reintento podría descontarle el saldo dos veces y crear dos tiquetes para la misma apuesta.

Con la clave de idempotencia, si el servidor ya procesó esa clave antes, devuelve la misma respuesta original sin volver a ejecutar nada. El cliente puede reintentar las veces que quiera de forma segura.

bash
curl -X POST http://localhost:8000/api/tiquetes \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: apuesta-unica-abc123" \
  -d '{"usuario_id": 1, "monto": 1000}'

---

## Si tuviera más tiempo

Lo primero que haría son tests. Escribiría tests de integración que golpeen los endpoints reales con una base de datos de test y verifiquen cada código HTTP posible.

También le falta autenticación. Hoy cualquiera puede consultar los tiquetes de cualquier usuario con solo conocer su ID. En producción eso no puede ser así.

La paginación: GET /api/usuarios/{id}/tiquetes devuelve todo sin límite. Si un usuario tiene miles de tiquetes, eso es un problema.

El diseño aunque no es importante para su funcionalidad, añadiria un poco de css para una mejor presentación.
