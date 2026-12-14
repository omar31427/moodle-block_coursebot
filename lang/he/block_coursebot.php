<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'עוזר הקורס';
$string['coursebot:addinstance'] = 'הוספת משבצת עוזר הקורס';
$string['coursebot:ask'] = 'שאילת שאלות את עוזר הקורס';
$string['coursebot:sync'] = 'סנכרון חומרי הקורס עם עוזר הקורס';
$string['serviceurl'] = 'כתובת השירות';
$string['serviceurl_desc'] = 'כתובת שירות ה-RAG של עוזר הקורס, למשל http://host.docker.internal:8001';
$string['apikey'] = 'מפתח API של השירות';
$string['apikey_desc'] = 'המפתח הסודי ששירות ה-RAG מצפה לקבל בכותרת X-Api-Key. יש לשמור אותו בסוד.';
$string['serviceconfigured'] = 'שירות: מוגדר';
$string['servicenotconfigured'] = 'שירות: לא מוגדר';
$string['serviceunavailable'] = 'עוזר הקורס אינו זמין כרגע. נסו שוב מאוחר יותר.';
$string['questionlabel'] = 'שאלו שאלה על הקורס';
$string['questionplaceholder'] = 'שאלו שאלה על הקורס...';
$string['send'] = 'שליחה';
$string['thinking'] = 'חושב…';
$string['syncmaterial'] = 'סנכרון חומרי הקורס';
$string['updated'] = 'עודכן';
$string['unchanged'] = 'ללא שינוי';
$string['failed'] = 'נכשל';
$string['removed'] = 'הוסר';
$string['removalfailed'] = 'לא ניתן היה להסיר קבצים שנמחקו מעוזר הקורס. נסו לסנכרן שוב.';
$string['syncsummary'] = '{$a->updated} עודכנו, {$a->unchanged} ללא שינוי, {$a->removed} הוסרו, {$a->failed} נכשלו';