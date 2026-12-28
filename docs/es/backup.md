# Procedimiento de copia de seguridad y restauración

[日本語](../backup.md) · [English](../en/backup.md) · [简体中文](../zh-Hans/backup.md) · [繁體中文](../zh-Hant/backup.md) · [한국어](../ko/backup.md) · Español · [Português](../pt/backup.md)

## Para hacer frente a fallos y eliminaciones accidentales

Como mínimo, guarde juntos los siguientes elementos.

- `config.local.php`
- Los archivos de la base de datos SQLite, como `reita.db`
- Los directorios `img/` y `thumbnail/`
- Si es necesario, los lugares donde se guardan las animaciones de dibujo, los PSD, etc.

Si copia solamente el archivo de la base de datos SQLite mientras está en funcionamiento, es posible que no incluya los datos más recientes cuando se usa WAL. Por eso debe hacer la copia mientras el tablón está detenido o usar la función de copia de seguridad de SQLite.

## Copia automática al migrar la base de datos

Desde v3.5, antes de actualizar el esquema de la base de datos se crea automáticamente una copia de seguridad coherente de SQLite en el directorio `backup/`. El nombre del archivo incluye la versión del esquema anterior a la actualización y la fecha y hora.

La copia automática solo abarca la base de datos. No incluye `config.local.php` ni las imágenes publicadas, por lo que no sustituye a la copia de seguridad habitual. Para restaurarla, detenga el servicio, traslade la base de datos actual a otro lugar y después devuelva el archivo de copia al nombre de base de datos indicado en `database.name` de `config.local.php`.

## Traslado temporal al eliminar publicaciones

Al eliminar una publicación con imagen, las imágenes, animaciones y miniaturas asociadas, junto con un manifiesto para la restauración, se trasladan temporalmente a `backup/delete-staging/` antes de actualizar la base de datos. Si falla la eliminación en la base de datos, los archivos se devuelven automáticamente a su lugar original; si se completa, se eliminan los archivos trasladados.

Si el proceso se interrumpe porque se forzó el cierre de PHP o se cayó el servidor, la recuperación se realiza automáticamente en el siguiente inicio. Si la publicación registrada en el manifiesto sigue en la base de datos, los archivos asociados se devuelven a `img/`; si ya se eliminó, se completa la eliminación de los archivos trasladados. Si otra solicitud está realizando la eliminación, se comprueba el bloqueo y se excluye de la recuperación.

Normalmente no queda ningún archivo en este directorio. Si después de un fallo quedan directorios `delete-*`, no los elimine de inmediato: compruebe el estado de la base de datos y de `img/`. Mantenga también la configuración que deniega el acceso HTTP a todo `backup/`.

Los datos cuya recuperación no se puede decidir, por ejemplo porque el manifiesto está dañado, falta o hay archivos que no figuran en él,
no se eliminan, sino que se ponen en cuarentena en `backup/delete-quarantine/`. El motivo de la cuarentena y la fecha y hora de detección se registran en el
`quarantine.json` de cada directorio. De forma predeterminada, los datos en cuarentena se conservan 30 días y después se eliminan al iniciar, con un máximo de 10
cada vez. No se eliminan automáticamente los que contienen directorios anidados o enlaces simbólicos ni los que
no siguen la convención de nombres.
