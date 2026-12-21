=== SMTP_EB ===
Contributors: eb
Tags: smtp, email, mail, email log, phpmailer
Requires at least: 5.9
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Envia els correus de WordPress per SMTP amb remitent personalitzat, registre d'enviaments i informes exportables a Excel.

== Description ==

SMTP_EB permet:

* Configurar un servidor SMTP propi (host, port, xifratge, autenticació), amb presets per a Gmail, Outlook/Microsoft 365, SendGrid, Mailgun i Brevo.
* Definir una adreça remitent (From) **diferent** del compte d'autenticació. Per exemple, autenticar-se amb info@hola.hola però enviar com web@hola.hola.
* Registrar tots els enviaments amb el seu estat (enviat, error, pendent) i el missatge d'error.
* Reintentar manualment o automàticament els correus fallits.
* Veure informes resum (total, enviats, errors, % d'èxit) i **exportar-los a Excel (.xlsx)**.
* Netejar automàticament els logs antics segons un període de retenció configurable.

La contrasenya SMTP es guarda xifrada i es pot definir alternativament a wp-config.php amb la constant `SMTPEB_SMTP_PASS`.

== Installation ==

1. Puja la carpeta `smtp-eb` a `/wp-content/plugins/`.
2. Executa `composer install` dins la carpeta del plugin (necessari per a l'exportació a .xlsx).
3. Activa el plugin des del menú «Plugins» de WordPress.
4. Ves a «SMTP_EB» al menú lateral i configura el teu servidor SMTP.
5. Fes servir el botó «Enviar prova» per validar la connexió.

== Frequently Asked Questions ==

= L'adreça remitent pot ser diferent del compte SMTP? =

Sí. El compte d'usuari/contrasenya només serveix per autenticar-se al servidor; l'adreça «From» visible és independent i es configura per separat. Assegura't que el domini tingui SPF/DKIM/DMARC correctes.

= Cal Composer? =

Només per a l'exportació a Excel (PhpSpreadsheet). La resta de funcions operen sense Composer.

== Changelog ==

= 1.2.4 =
* Instruccions de configuració per a cada proveïdor.

= 1.2.3 =
* Logo a la pantalla d'actualitzacions i a les pàgines del plugin.

= 1.2.2 =
* L'enllaç del lloc web del plugin apunta a elisabetblanch.com/smtp-eb.

= 1.2.1 =
* Versió de prova del sistema d'actualitzacions, sense canvis de funcionament.

= 1.2.0 =
* Actualitzacions automàtiques des de les releases de GitHub.

= 1.1.0 =
* Seguretat: l'exportació a Excel escriu sempre text (evita la injecció de fórmules).
* Seguretat: PhpSpreadsheet actualitzat a 1.30.9.
* Correcció: els reintents ja no dupliquen correus ni envien correus buits.
* Correcció: la contrasenya ja no es xifra dues vegades en el primer desat.
* Privadesa: el contingut dels correus no es desa per defecte.
* Cal WordPress 5.9 o superior.

= 1.0.0 =
* Versió inicial: configuració SMTP amb presets, remitent personalitzat, logs, reintents, informes i exportació a .xlsx, neteja automàtica.
