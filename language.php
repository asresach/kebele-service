ህ ማለት lang.php ውስጥ እነዚህ 4 keys አልተጨመሩም ወይም በተሳሳተ ቦታ ተጨምረዋል ማለት ነው።

እባክህ C:\xampp3\htdocs\project\lang.php ክፈት።

1) "en" => [ ውስጥ ይህን ጨምር
"track_question"=>"How can I track my application?",
"track_question_desc"=>"Use the Track Application page with your application number to check the status.",

"docs_required"=>"What documents are required?",
"docs_required_desc"=>"Required documents include identity proof, photos and supporting documents.",
2) "am" => [ ውስጥ ይህን ጨምር
"track_question"=>"ማመልከቻዬን እንዴት መከታተል እችላለሁ?",
"track_question_desc"=>"የማመልከቻ ቁጥርዎን በመጠቀም ሁኔታውን ይመልከቱ።",

"docs_required"=>"ምን ሰነዶች ያስፈልጋሉ?",
"docs_required_desc"=>"የመታወቂያ ማረጋገጫ፣ ፎቶ እና ተጨማሪ ሰነዶች ያስፈልጋሉ።",

ከዚያ:

Ctrl + S አድርግ
XAMPP → Apache Stop
እንደገና Start
Browser ላይ Ctrl + F5

ካልጠፋ ደግሞ ምናልባት lang.php እየተጫነ ያለው ሌላ file ሊሆን ይችላል። በዚያ ጊዜ የ index.php ላይ ከላይ ያለውን:

include "lang.php";

ያለበትን ክፍል ላክልኝ።