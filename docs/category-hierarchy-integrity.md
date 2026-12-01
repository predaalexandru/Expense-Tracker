# Integritatea ierarhiei categoriilor

## Garanții oferite de baza de date

Tabela `categories` păstrează cheia externă compusă dintre `parent_id`, `user_id` și `category_type` către `id`, `user_id` și `category_type` ale părintelui. Astfel, un copil nu poate referi o categorie a altui utilizator sau o categorie cu alt tip. Ștergerea și modificarea părintelui rămân restricționate conform cheii externe.

Constrângerea SQL `categories_not_own_parent_check` nu este definită: expresia ar trebui să compare `parent_id` cu `id`, dar `id` este `AUTO_INCREMENT`, iar MySQL și MariaDB nu permit referirea coloanei `AUTO_INCREMENT` într-un `CHECK`.

## Garanții oferite de Laravel

`CategoryHierarchy` respinge auto-parentarea și mutările care ar crea un ciclu. Verifică proprietarul și tipul categoriei părinte. Verificările se aplică la endpoint-urile de creare și modificare prin Form Requests și controller, precum și la salvările de modele Eloquent prin evenimentul `saving` al modelului `Category`.

Categorii implicite sunt create în ordinea părinte apoi copil, prin `DefaultCategoryProvisioner`. Testele feature verifică endpoint-urile, salvările Eloquent și restricțiile relației.

Aceste garanții Laravel nu se aplică operațiilor care ocolesc modelele și evenimentele Eloquent, precum SQL direct sau actualizări bulk prin Query Builder. Cheia externă SQL continuă să protejeze proprietatea și tipul, dar auto-parentarea și ciclurile nu sunt interzise la acel nivel.
