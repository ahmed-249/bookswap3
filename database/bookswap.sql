-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 11, 2025 at 09:56 AM
-- Server version: 10.4.22-MariaDB
-- PHP Version: 8.0.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bookswap`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `author` varchar(100) NOT NULL,
  `language` varchar(50) DEFAULT 'العربية',
  `pages` int(11) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `condition` enum('new','excellent','good','fair') NOT NULL DEFAULT 'good',
  `status` enum('available','exchanged') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `user_id`, `title`, `slug`, `author`, `language`, `pages`, `image_path`, `description`, `created_at`, `updated_at`, `condition`, `status`) VALUES
(35, 16, 'أمواج أكما', 'أمواج-أكما', 'عمرو عبد الحميد', '', 380, 'assets/books/book_68612a712fb80.jfif', 'أمواج أكما&amp;amp;amp;amp;quot; هو الجزء الثالث والأخير من ثلاثية قواعد جارتين، وهي سلسلة روائية فانتازية مشوّقة كتبها الكاتب العربي عمرو عبد الحميد.\r\nفي هذا الجزء، تتصاعد وتيرة الأحداث وتُكشف العديد من الأسرار التي ظلت غامضة في الجزأين السابقين (أرض زيكولا واماريتا). الرواية تدمج بين عالم الخيال، والحكمة، والصراع السياسي، وتحمل طابعًا فلسفيًا عن السلطة والحرية واستخدام الذكاء مقابل العاطفة.\r\n\r\nتُعد &amp;amp;amp;amp;quot;أمواج أكما&amp;amp;amp;amp;quot; ختامًا ملحميًا للسلسلة وتقدم إجابات على تساؤلات القارئ منذ بداية السلسلة.', '2025-06-29 11:58:41', '2025-07-02 14:09:25', 'good', 'available'),
(36, 16, 'دقات الشامو', 'دقات-الشامو', 'عمرو عبد الحميد', '', 400, 'assets/books/book_68612b33e6d22.jfif', 'رواية &amp;amp;amp;amp;amp;quot;دقات الشامو&amp;amp;amp;amp;amp;quot; هي الجزء الثالث والأخير من سلسلة &amp;amp;amp;amp;amp;quot;قواعد جارتين&amp;amp;amp;amp;amp;quot; للكاتب المصري عمرو عبد الحميد. تدور أحداث الرواية في عالم خيالي مستقبلي، حيث تتشابك القيم الإنسانية مع التحديات الكبرى. تستكمل الرواية مغامرات الشخصيات الرئيسية، وتتناول موضوعات مثل الهوية، السلطة، والحرية.', '2025-06-29 12:01:55', '2025-07-02 07:04:54', 'good', 'available'),
(38, 23, 'إنك لمن المنظرين.. حكاية نصف شيطان', NULL, 'إيمان الوكيل', 'العربية', 141, 'assets/books/book_68612c6cd56ec.jfif', 'رواية &quot;إنك لمن المنظرين.. حكاية نصف شيطان&quot; للكاتبة إيمان الوكيل تتناول قصة شخصية غامضة نصفها إبليس ونصفها جن، وعلاقتها ببشرية تعاني من القمع باسم الدين. الرواية تغوص في عالم الرعب والغموض والخيال، فتطرح أسئلة حول من نلتقي بهم في حياتنا اليومية؛ هل هم بشريون أم شياطين؟ تتناول الرؤية الشريرة والصفات البشرية السلبية مثل التكبر والأنانية، وتُبرز الصراع بين الظاهر والباطن داخل الشخصيات', '2025-06-29 12:07:08', '2025-06-29 12:07:08', 'good', 'available'),
(39, 23, 'شعب الله المختار', NULL, 'علي أحمد باكثير الكندي', 'العربية', 134, 'assets/books/book_68612d344eca8.jfif', 'شعب الله المختار&quot; هي مسرحية سياسية من تأليف الأديب اليمني–المصري علي أحمد باكثير، صدرت عام 1956. تتناول المسرحية في أربعة فصول روح السخرية والرمزية مع تركيز على الأزمة بعد نكسة 1948، حيث تجري الأحداث في فلسطين داخل فندق فاخر يلتقي فيه يهود من شتّى أنحاء العالم. عبر حوارات ساخرة، يعرض باكثير الصراعات اليهودية الداخلية بين المتحمّسين للصهيونية والمراجعلمين الناقمين عليها. تتنبأ المسرحية بتفكّك الكيان الصهيوني من الداخل وأثر المقاومة، وتوثّق رؤيته بصبغة ناقدة مفعمة بالقومية والعروبة.', '2025-06-29 12:10:28', '2025-06-29 12:10:28', 'excellent', 'available'),
(40, 23, 'الفرسان الثلاثة', NULL, 'ألكسندر ديماس', 'العربية', 237, 'assets/books/book_68612d9d8b84d.jfif', 'رواية تاريخية ومغامرات مشوقة من تأليف ألكسندر ديماس (Alexandre Dumas)، صدرت عام 1844. تدور أحداثها في فرنسا خلال القرن السابع عشر، حيث يقود الكاردينال ريشليو لعبة سياسية معقدة بهدف تقويض نفوذ الملك لويس الثالث عشر. يظهر شاب طموح يُدعى دارتانيان، ينضم إلى اثنين من فرسان الملك—آثوس–بورثوس–أراميس (الثلاثة الأصليين)، في خضم معارك، مكائد، ومطاردات، جميعها بأجواء “الواحد للجميع، والجميع للواحد', '2025-06-29 12:12:13', '2025-06-29 12:12:13', 'good', 'available'),
(41, 23, 'القادمون', NULL, 'أحمد خالد مصطفى', 'العربية', 334, 'assets/books/book_68612e145ae2d.jfif', 'القادمون&quot; هي رواية خيال سياسي وغيبي (Historical Fiction/Mystery) من تأليف أحمد خالد مصطفى، صدرت في نوفمبر 2023 عن دار عصير الكتب. تدور حول فتن نهاية الزمان، حيث تستعد البشرية لفتنة كونية، وتظهر قوى خفية (شياطين، منظمات سرية)، مع توظيف تقنية الذكاء الاصطناعي في سرد رمزي يحمل دوافع دينية وتاريخية', '2025-06-29 12:14:12', '2025-06-29 12:14:12', 'excellent', 'available'),
(42, 23, 'الشيطان بيحكي', NULL, 'احمد خالد مصطفى', 'العربية', 384, 'assets/books/book_68612e828e58a.jfif', 'رواية &quot;الشيطان يحكي&quot; للكاتب أحمد خالد مصطفى تأخذ القارئ في حوار فلسفي مدروس، حيث يقوم الشيطان، بصوت الراوي، بكشف ألغاز حول الخير والشر وطبيعة النفس البشرية عبر قصص متنوعة ترتبط بعوالم الماورائيات، التاريخ، والسياسة \r\nyoutube.com\r\n+8\r\nnorkitab.com\r\n+8\r\nmulakhaskitab.com\r\n+8\r\n.\r\n\r\nتتكوّن الرواية من 14 قصة مترابطة، مثل قصة المنطقة 51، انتحار جماعي، مثلث برمودا، طقوس الشعوذة، إرسال عرض لنظريات غريبة، وتوصّلات متناقضة بين الماورائيات والعلوم \r\n. الأسلوب يجمع بين الرعب، الفلسفة، التاريخ، والخيال العلمي، ويطرح تساؤلات حول العدالة الإلهية ووجود الشر لدي البشر', '2025-06-29 12:16:02', '2025-06-29 12:16:02', 'excellent', 'available'),
(43, 24, 'ارض السافلين', NULL, 'د. أحمد خالد مصطفى', 'العربية', 392, 'assets/books/book_68612fb9f00c8.jfif', 'تأخذنا رواية &quot;أرض السافلين&quot; في رحلة فانتازية رمزية تجري عبر سبعة عوالم تمثل جوانب مظلمة من النفس والمجتمعات. الرواية تبدأ بدعوة إلى التخلي عن القيم المألوفة والانغماس في عالم السفالة، حيث تتلاشى القوانين وتنكسر الأقنعة. يستعرض الكاتب عبر سرد نابض الرمز والغموض كيف يتحول الأفراد إلى &quot;سافلين&quot; يسيرون مع السافلين، في حكاية تجمع ما بين الخيال، الفلسفة، والتحذير الأخلاقي.', '2025-06-29 12:21:13', '2025-06-29 12:21:13', 'excellent', 'available'),
(44, 24, 'حضارة العرب', NULL, 'غوستاف لوبون', 'العربية', 560, 'assets/books/book_6861307385ae2.jfif', 'كتاب «حضارة العرب» من تأليف المؤرخ الفرنسي غوستاف لوبون (Gustave Le Bon)، يُعتبر من أوائل الدراسات الغربية التي قدمت العرب والحضارة الإسلامية بنزاهة وعلمية. يتناول الكتاب نشأة العرب، نشاطهم الحضاري قبل الإسلام وبعده، تخصصهم في العلوم والفنون، أخلاقهم، عاداتهم، نظامهم السياسي، إنجازاتهم في الزراعة والتجارة، ودور المرأة في المجتمع العربي\r\n. ناب عن التحيز الأوروبي المعتاد في ذلك العصر، وأعطى صورة موضوعية عن الحضارة العربية الإسلامية', '2025-06-29 12:24:19', '2025-06-29 12:24:19', 'good', 'available'),
(45, 24, 'الموسوعة في التاريخ الاسلامي', NULL, 'د. راغب السرجاني', 'العربية', 984, 'assets/books/book_6861374da0b9f.jfif', 'تُعد &quot;الموسوعة الميسرة في التاريخ الإسلامي&quot; مرجعًا شاملاً ومبسطًا للتاريخ الإسلامي، حيث تقدم سردًا زمنيًا متسلسلًا للأحداث الرئيسية منذ بعثة النبي محمد صلى الله عليه وسلم وحتى العصر الحديث. تغطي الموسوعة مراحل الخلافة الراشدة، والدول الأموية، العباسية، الفاطمية، الأيوبية، المماليك، والعثمانية، بالإضافة إلى تاريخ الأندلس والأقليات المسلمة في مختلف أنحاء العالم. تم إعداد الكتاب بأسلوب سهل وميسر، مما يجعله مناسبًا للقراء من مختلف المستويات.', '2025-06-29 12:53:33', '2025-06-30 05:32:48', 'good', 'available'),
(46, 24, 'بروتوكولات حكماء صهيون', NULL, 'منصور عبد الحكيم', 'العربية', 737, 'assets/books/book_686138182e555.jfif', 'يُعد هذا الكتاب من أبرز الأعمال التي تتناول ما يُزعم أنه خطة سرية للسيطرة على العالم، والتي تُنسب إلى مجموعة من الحاخامات اليهود. يتألف الكتاب من مجموعة من البروتوكولات التي تُفصّل استراتيجيات سياسية واقتصادية واجتماعية تهدف إلى الهيمنة العالمية. يُركّز المؤلف على تحليل هذه البروتوكولات، مُعتبرًا إياها دليلًا على مؤامرة يهودية مزعومة. ومع ذلك، يُشير العديد من الباحثين إلى أن هذه البروتوكولات قد تكون ملفقة، حيث لا توجد أدلة تاريخية تدعم صحتها. على الرغم من ذلك، لا يزال الكتاب يُستخدم في بعض الأوساط كمرجع لفهم ما يُعتقد أنه مؤامرات عالمية.', '2025-06-29 12:56:56', '2025-06-29 12:56:56', 'new', 'available'),
(47, 24, 'مغامرات شيرلوك هولمز', NULL, 'آرثر كونان دويل', 'العربية', 406, 'assets/books/book_68613896c8bf8.jfif', 'تُعد هذه السلسلة من القصص البوليسية الكلاسيكية التي قدمت شخصية المحقق الأسطوري شيرلوك هولمز، الذي يمتاز بقدراته الاستنتاجية الفائقة. تدور أحداث القصص في لندن، حيث يواجه هولمز وصديقه المخلص، الدكتور جون واطسون، مجموعة من القضايا المعقدة التي تتطلب حلاً عبقريًا. تتميز القصص بتشابك الأحداث، والذكاء في الحلول، والقدرة على إبقاء القارئ في حالة من التشويق المستمر.', '2025-06-29 12:59:02', '2025-06-29 12:59:02', 'fair', 'available'),
(48, 25, 'تاريخ الحروب الصليبية', NULL, 'محمد سهيل طقوش', 'العربية', 752, 'assets/books/book_686139694cfba.jfif', 'يُعد هذا الكتاب من أبرز الدراسات العربية التي تتناول تاريخ الحروب الصليبية بين عامي 1096 و1291م. يقدم المؤلف تحليلًا شاملاً للأسباب الدينية والاقتصادية والاجتماعية التي أدت إلى اندلاع هذه الحروب، بالإضافة إلى استعراض مفصل لأهم الحملات الصليبية، مثل الحملة الأولى والثانية والثالثة، مع التركيز على معركة حطين عام 1187م ودور القائد صلاح الدين الأيوبي في تحرير القدس. كما يناقش الكتاب تأثير هذه الحروب على العالمين الإسلامي والمسيحي، والنتائج المترتبة عليها من الناحيتين السياسية والثقافية.\r\n\r\nيتميز الكتاب بأسلوبه السردي المشوق، الذي يجمع بين الدقة العلمية واللغة السهلة، مما يجعله مرجعًا قيمًا للمهتمين بتاريخ الحروب الصليبية.', '2025-06-29 13:02:33', '2025-06-29 13:02:33', 'new', 'available'),
(49, 25, 'قصر شمهروش', NULL, 'مصطفى أشرف', 'العربية', 280, 'assets/books/book_686139e28203c.jfif', 'الجزء الثاني من سلسلة الرعب والإثارة &quot;إرث من الجان&quot; للكاتب مصطفى أشرف يتابع رحلة الشاب سعفان وأصدقائه إلى قصر مهجور يُدعى شمهروش — المعروف بأنه مقر لملك الجن حسب الأساطير الشعبية في بعض قرى مصر. في هذا الجزء، تتشابك عوالم متعددة عبر ثلاثة أزمنة، حيث يصحب القصر أبطال الرواية خلال مغامرة غامضة تشمل طقوسًا وأسرارًا قديمة، وأحداث غير طبيعية تهدد عقولهم وتفتح أبوابًا لعوالم أخرى', '2025-06-29 13:04:34', '2025-06-29 13:04:34', 'fair', 'available'),
(50, 25, 'أرسين لوبين في وكالة بارنيت', NULL, 'موريس لوبلان', 'العربية', 241, 'assets/books/book_68613a3eca3fd.jfif', 'يتكون هذا الإصدار من ثمانيِ قصص بوليسية مترابطة، يظهر فيها المحقق &quot;بيشو&quot; وهو يعجز عن حل عدد من القضايا المعقدة حتى يستعين بـ &quot;جيم بارنيت&quot;، محقق خاص من وكالة &quot;بارنيت وشركاه للاستعلامات المجانية&quot;. يتميز بارنيت بدهائه وروحه الساخرة وقدرته على استدراج المعلومات والعثور على حلول في لمح البصر. وفي نهاية كل قصة، يُكتشف أن بارنيت هو في الحقيقة أرسين لوبين—اللص العبقري الذي يتلاعب بالشرطة ويكافئ نفسه بالغنيمة بدل الخير فقط', '2025-06-29 13:06:06', '2025-06-29 13:06:06', 'new', 'available'),
(51, 25, 'أرسين لوبين يواجه شرلوك هولمز', NULL, 'موريس لوبلان', 'العربية', 312, 'assets/books/book_68613ad4ddc52.jfif', 'صدرت الرواية الأصلية عام 1908 تحت عنوان Arsène Lupin contre Herlock Sholmès وتضم قصتين: &quot;السيدة الشقراء&quot; و**&quot;الشمعدان اليهودي&quot;** \r\n\r\nتدور الأحداث في مواجهتين بين اللص العبقري &quot;أرسين لوبين&quot; والمحقق الإنكليزي (الذي تحول لاحقًا إلى &quot;هرلوك شولمز&quot; لأسباب حقوقية) \r\nتضم الرواية مزيجًا من المؤامرات البوليسية الذكية والطابع الكوميدي في تعاطي لوبين مع خصمه .', '2025-06-29 13:08:36', '2025-06-29 13:08:36', 'excellent', 'available'),
(53, 25, 'الاستشراق وتشكيل نظرة الغرب للإسلام', NULL, 'محمد عبد الله الشرقاوي', 'العربية', 422, 'assets/books/book_68613bf26baaf.jfif', 'يتناول الكتاب ظاهرة الاستشراق كنموذج فريد في تاريخ الحضارات الغربية، من بداياته كأداة لصياغة صورة مشوهة عن الإسلام، مرورًا بأدواره السياسية والثقافية في خدمة الاستعمار، وصولًا إلى تأثيراته الفكرية على المجتمعات المسلمة. يعتمد المؤلف في تحليله على كتابات المستشرقين أنفسهم، لا على مصادر ثانوية، ويستعرض أدوارهم في الجامعات ودور الكتب والمخطوطات في تشكيل صورة الإسلام لدى الغرب والمجتمع الإسلامي', '2025-06-29 13:13:22', '2025-06-29 13:13:22', 'new', 'available'),
(54, 25, 'الأندلس من الفتح إلى السقوط', NULL, 'راغب السرجاني', 'العربية', 800, 'assets/books/book_68613c5265b70.jfif', 'يُعد الكتاب سردًا متكاملًا لتاريخ الأندلس منذ بداية الفتح الإسلامي عام 711م وصولًا إلى سقوط آخر معاقل المسلمين في غرناطة عام 1492م. يستعرض المؤلف أبرز الفترات التاريخية: الخلافة الأموية، ملوك الطوائف، المرابطين، الموحدين، ثم سقوط غرناطة، مع التركيز على أسباب انهيار الوحدة الإسلامية وأدوار القوى المسيحية في التوسع الأوروبي', '2025-06-29 13:14:58', '2025-06-29 13:14:58', 'fair', 'available'),
(55, 33, 'تميم الداري رواية', NULL, 'منصور عبد الحكيم', 'العربية', 244, 'assets/books/book_68613cd3cf3a0.jfif', 'رواية خيال معاصر تتناول فكرة رواية استباقية تحاكي مؤامرات تحوي طابعًا دينيًا وتاريخيًا، مستوحاة من قصص الصحابي تميم الداري الذي حضر المسيح الدجال، فتنسج الأحداث بين عالم اليوم وعوالم جوف الأرض، حيث ممالك تحت الأرض مثل &quot;555&quot; و&quot;666&quot; التي يقودها ملك وحشي. يستخدم المؤلف أسلوب سرد سلس يمزج بين الخيال، المؤامرات، الماسونية، والإشارات الدينية، ليخلق عالماً يتخلله الغموض والإثارة والدهشة', '2025-06-29 13:17:07', '2025-06-29 13:17:07', 'new', 'available'),
(57, 33, 'رواية قواعد الرعب العشرون', NULL, 'عمرو صالح', 'العربية', 308, 'assets/books/book_68613d78bde00.jfif', 'رواية ساخرة ومرعبة تستعرض 20 قاعدة شائعة في أفلام وأدب الرعب (مثل البيت المسكون، الدمى الشريرة، قبو المنزل، إلخ)، لكن بطريقة ساخرة تهكّمية. تُحاكي الحاملات النمطية للرعب لتهزمها بأسلوب فكاهي معبر. تحذير: الرواية مليئة بالسخرية من أفكار الرعب الكلاسيكية، فلن تستمتع بها إن لم يكن لديك حس دعابة تجاه هذا النوع', '2025-06-29 13:19:52', '2025-06-29 13:19:52', 'good', 'available'),
(58, 33, 'قواعد جارتين', NULL, 'عمرو عبد الحميد', 'العربية', 336, 'assets/books/book_68613dd67bdcc.jfif', '\"قواعد جارتين\" تأخذ القارئ في رحلة إلى عالم خيالي غامض يُعرف باسم جارتين، حيث تُفرض قوانين صارمة على سكانه مثل \"لا يعيش أحد أكثر من خمسين عامًا\"، وأخرى تتعلق بالموت والإعادة. يتعرض أهل هذا العالم للعقاب الشديد في حال مخالفة هذه القواعد. القصة تركز على الطبيب فاضل الذي يصل إلى قرية بني عيسى ويكتشف الصلة الغامضة بينه وبين فتاة من جارتين. ينطلق الاثنان في مغامرة للكشف عن الأسرار المظلمة لهذا العالم، في مزيج من الفانتازيا، الغموض، ورسائل فلسفية حول الحرية والعدالة', '2025-06-29 13:21:26', '2025-06-29 13:21:26', 'new', 'available'),
(59, 33, 'فتاة من الشرق', NULL, 'نوران خالد', 'العربية', 271, 'assets/books/book_68613e6fac33d.jfif', 'تبدأ القصة مع &quot;نورسان&quot;، الفتاة الشركسية التي نشأت في ظل صراع الحكم العثماني مع أوروبا. تواجه عائلتها تهديدًا من الروس، مما يدفعهم للهروب إلى جنوب بلغاريا. تستمر الرواية عبر أجيال، حيث تتابع حياة الحفيدة &quot;مِيري&quot; في مواجهة تحديات جديدة تتعلق بالزمن والذكريات والهوية في بلدها الجديد. الرواية تُظهر الصراع بين الخوف الذي يدفع للفرار والحنين الذي يعيد للمقاومة.', '2025-06-29 13:23:59', '2025-06-29 13:23:59', 'new', 'available'),
(61, 27, 'كتاب قصة التتار من البداية الى عين جالوت', NULL, 'راغب السرجاني', 'العربية', 424, 'assets/books/book_686140ce20c53.jfif', 'يتناول الكتاب تاريخ التتار منذ نشأتهم في منغوليا على يد جنكيزخان، مرورًا بغزواتهم المدمرة للبلاد الإسلامية، وصولًا إلى معركة عين جالوت التي كانت نقطة تحول فارقة في تاريخ الأمة الإسلامية. يستعرض الكتاب الأحداث بتفصيل، مع التركيز على الدروس المستفادة من تلك الحقبة.', '2025-06-29 13:34:06', '2025-06-29 13:34:06', 'good', 'available'),
(62, 27, 'تيمورلنك', NULL, 'منصور عبد الحكيم', 'العربية', 188, 'assets/books/book_686142686a444.jfif', 'يتناول الكتاب سيرة القائد المغولي تيمورلنك، الذي عاش في القرن الرابع عشر الميلادي، وُلد عام 1336 م في مدينة كش (التي تُعرف الآن بشهر سبز، جنوب سمرقند) وكان ينتمي إلى قبيلة البرلاس الأوزبكية. على الرغم من أنه لم يحمل لقب إمبراطور أو ملك، إلا أن قوته العسكرية كانت تعادل قوة أجداده من المغول مثل جنكيزخان وهولاكو.\r\nاستطاع تيمورلنك جمع قبائل التتار وتوحيدها تحت حكمه، ثم شرع في غزواته التي شملت العالم الإسلامي، حيث احتل العراق وبلاد الشام، وحقق انتصارًا كبيرًا على الإمبراطورية العثمانية في معركة أنقرة عام 1402م. توفي السلطان العثماني بايزيد الأول في الأسر بعد هذه الهزيمة.\r\nيغطي الكتاب حياة تيمورلنك منذ مولده حتى وفاته، مرورًا بتأسيسه لإمبراطورية واسعة ضمت مناطق من الهند إلى الشام، وصولًا إلى بلاد الروس. توفي تيمورلنك عام 807 هـ (1405م) أثناء توجهه لغزو الصين، ودفن في سمرقند حيث ضريحه الشهير. بعد وفاته، تفككت إمبراطوريته نتيجة للصراعات بين أحفاده وأبنائه.', '2025-06-29 13:40:56', '2025-06-29 13:40:56', 'new', 'available'),
(63, 27, 'ملوك الدنيا الاربعة سليمان عليه السلام', NULL, 'منصور عبد الحكيم', 'العربية', 270, 'assets/books/book_6861430594fde.jfif', 'يتناول الكتاب سيرة نبي الله سليمان عليه السلام، مع التركيز على حكمته، عدله، وتفاصيل قصصه مع ملكة سبأ، تسخير الرياح، الجن، والشياطين له، وتعلمه منطق الطير.', '2025-06-29 13:43:33', '2025-06-29 13:43:33', 'new', 'available'),
(64, 27, 'وادي الذئاب المنسية', NULL, 'عمرو عبد الحميد', 'العربية', 0, 'assets/books/book_68614359c4d48.jfif', 'تبدأ أحداث الرواية في عام 1921، حيث يعيش الشاب موسى في قرية البهو فريك. يكتشف موسى طاحونة قديمة تحمل أسرارًا غامضة، ويصادف ذئبًا رهيبًا يغير مجرى حياته. بعد قتله للذئب، يفقد موسى عقله ويحمله على ظهره حتى وفاته، ليُدفن معه في قبر واحد.\r\nفي الزمن المعاصر، يرى خالد حسني صورة قديمة لجده مع موسى والذئب، مما يثير اهتمامه. يكتشف أن الذئب يعود إلى أرض زيكولا، ويقرر العودة إلى السرداب السري لفك اللعنة التي أصابت ابنه. ترافقه في رحلته مروة، باحثة في علم الحفريات، وتواجهان تحديات ومخاطر في عالم زيكولا المليء بالذئاب والملديين.', '2025-06-29 13:44:57', '2025-07-01 01:09:08', 'excellent', 'available'),
(68, 16, 'فن اللامبالاة', NULL, 'مارك مانسون', 'العربية', 271, 'assets/books/book_6870c10bdd052.jfif', 'كتاب يندرج ضمن التنمية الذاتية، يُعرّف بأسلوبه الصريح والمباشر، حيث يقدم ما يسميه &quot;لامبالاة ذكية&quot;: أي الاهتمام فقط بالأشياء المهمة والتخلي عن المطاردة المستمرة للكمالية أو الإيجابية الزائدة \r\nKetabpedia\r\n+2\r\nKashkool Books\r\n+2\r\nroyasaudi.com\r\n+2\r\n. يؤكد مانسون أن السعادة ليست هدفًا بحد ذاتها، بل نتيجة لتقبّل المعاناة، الفشل، وتحمّل المسؤولية ', '2025-07-11 07:45:15', '2025-07-11 07:45:15', 'good', 'available');

-- --------------------------------------------------------

--
-- Table structure for table `book_categories`
--

CREATE TABLE `book_categories` (
  `book_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `book_categories`
--

INSERT INTO `book_categories` (`book_id`, `category_id`) VALUES
(35, 11),
(35, 25),
(36, 11),
(36, 25),
(46, 5),
(68, 16);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'أدب', 'literature', 'الروايات والقصص والشعر والأدب العالمي', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(2, 'علوم', 'science', 'الكتب العلمية والفيزياء والكيمياء والأحياء', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(3, 'تكنولوجيا', 'technology', 'البرمجة وتطوير الويب والذكاء الاصطناعي', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(4, 'تطوير ذاتي', 'self-development', 'تطوير المهارات الشخصية والقيادية', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(5, 'تاريخ', 'history', 'الكتب التاريخية والحضارات القديمة', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(6, 'فلسفة', 'philosophy', 'الفلسفة والمنطق والتفكير النقدي', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(7, 'دين', 'religion', 'الكتب الدينية والتفسير والفقه', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(8, 'أطفال', 'children', 'قصص وكتب الأطفال', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(9, 'طبخ', 'cooking', 'كتب الطبخ والمأكولات', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(10, 'فنون', 'arts', 'الرسم والموسيقى والتصوير الفوتوغرافي', '2025-06-26 08:44:29', '2025-06-26 08:44:29'),
(11, 'روايات', 'novels', 'الروايات العربية والعالمية بأنواعها', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(12, 'قصص قصيرة', 'short-stories', 'مجموعات القصص القصيرة الأدبية', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(13, 'الشعر', 'poetry', 'القصائد والدواوين الشعرية', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(14, 'اقتصاد', 'economy', 'الكتب الاقتصادية والمالية', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(15, 'إدارة أعمال', 'business', 'القيادة، ريادة الأعمال، التسويق والإدارة', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(16, 'تنمية بشرية', 'personal-growth', 'مهارات الحياة وتطوير الذات', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(17, 'تعليم', 'education', 'الكتب التعليمية والمناهج الدراسية', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(18, 'لغات', 'languages', 'كتب تعلم اللغات الأجنبية والعربية', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(19, 'رياضيات', 'mathematics', 'الرياضيات بمستوياتها المختلفة', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(20, 'البرمجة', 'programming', 'كتب لغات البرمجة المختلفة', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(21, 'ذكاء اصطناعي', 'ai', 'الكتب المتعلقة بالذكاء الاصطناعي والتعلم الآلي', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(22, 'أمن سيبراني', 'cybersecurity', 'كتب أمن المعلومات والشبكات', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(23, 'روايات بوليسية', 'detective-novels', 'قصص الجرائم والغموض', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(24, 'خيال علمي', 'sci-fi', 'روايات الخيال العلمي والمستقبل', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(25, 'خيال وفانتازيا', 'fantasy', 'روايات الفانتازيا والسحر', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(26, 'سيرة ذاتية', 'biography', 'كتب السيرة الذاتية والشخصيات الملهمة', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(27, 'كتب دينية متنوعة', 'islamic-books', 'كتب العقيدة، التفسير، والحديث', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(28, 'طب', 'medicine', 'الطب البشري والصحة العامة', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(29, 'علم نفس', 'psychology', 'التحليل النفسي والسلوك البشري', '2025-06-29 11:54:43', '2025-06-29 11:54:43'),
(30, 'قانون', 'law', 'القوانين والأنظمة والدراسات القانونية', '2025-06-29 11:54:43', '2025-06-29 11:54:43');

-- --------------------------------------------------------

--
-- Table structure for table `cities`
--

CREATE TABLE `cities` (
  `id` int(11) NOT NULL,
  `state_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `cities`
--

INSERT INTO `cities` (`id`, `state_id`, `name`) VALUES
(1, 1, 'الخرطوم'),
(2, 1, 'أم درمان'),
(3, 1, 'بحري'),
(4, 1, 'شرق النيل'),
(5, 1, 'سوبا'),
(6, 1, 'الكدرو'),
(7, 1, 'الثورات'),
(8, 1, 'امبدة'),
(9, 1, 'الجيلي'),
(10, 1, 'الازهري'),
(11, 1, 'الشجرة'),
(12, 1, 'بري'),
(13, 1, 'الحاج يوسف'),
(14, 2, 'ود مدني'),
(15, 2, 'المناقل'),
(16, 2, 'الحصاحيصا'),
(17, 2, 'الكاملين'),
(18, 2, 'رفاعة'),
(19, 2, 'أبو قوتة'),
(20, 2, 'القرشي'),
(21, 3, 'القضارف'),
(22, 3, 'دوكة'),
(23, 3, 'الشواك'),
(24, 3, 'باسندة'),
(25, 3, 'القلابات'),
(26, 3, 'الفاو'),
(27, 3, 'اللكدي'),
(28, 4, 'كسلا'),
(29, 4, 'خشم القربة'),
(30, 4, 'أروما'),
(31, 4, 'ود الحليو'),
(32, 4, 'تلكوك'),
(33, 4, 'همشكوريب'),
(34, 4, 'حلفا الجديدة'),
(35, 5, 'بورتسودان'),
(36, 5, 'سواكن'),
(37, 5, 'طوكر'),
(38, 5, 'سنكات'),
(39, 5, 'هيا'),
(40, 5, 'أوسيف'),
(41, 5, 'أربعات'),
(42, 6, 'سنار'),
(43, 6, 'سنجة'),
(44, 6, 'حوش بانقا'),
(45, 6, 'ديم'),
(46, 6, 'قريضة'),
(47, 6, 'كادوقلي'),
(48, 6, 'كركوج'),
(49, 7, 'الدمازين'),
(50, 7, 'الروصيرص'),
(51, 7, 'رهد العبيد'),
(52, 7, 'بلاية'),
(53, 7, 'كركوج'),
(54, 7, 'سنكات'),
(55, 7, 'دقلا'),
(56, 8, 'كوستي'),
(57, 8, 'ربك'),
(58, 8, 'الدويم'),
(59, 8, 'أبيي'),
(60, 8, 'الواحة'),
(61, 8, 'الدلنج'),
(62, 8, 'الدبة'),
(63, 9, 'الأبيض'),
(64, 9, 'أم روابة'),
(65, 9, 'الرهد'),
(66, 9, 'الشنينة'),
(67, 9, 'الحماداب'),
(68, 9, 'كوستي'),
(69, 9, 'شريفات'),
(70, 10, 'كادقلي'),
(71, 10, 'الدلنج'),
(72, 10, 'بحر العرب'),
(73, 10, 'رنك'),
(74, 10, 'كوستي'),
(75, 10, 'دوبيت'),
(76, 10, 'قلابات'),
(77, 11, 'الفولة'),
(78, 11, 'النهود'),
(79, 11, 'كادوقلي'),
(80, 11, 'قولو'),
(81, 11, 'ناقل'),
(82, 11, 'دالنج'),
(83, 11, 'مرشنق'),
(84, 12, 'الفاشر'),
(85, 12, 'كتم'),
(86, 12, 'زغلى'),
(87, 12, 'القريشة'),
(88, 12, 'قوز'),
(89, 12, 'بارا'),
(90, 12, 'تلس'),
(91, 13, 'نيالا'),
(92, 13, 'كاس'),
(93, 13, 'سلام'),
(94, 13, 'الروصيرص'),
(95, 13, 'الركابية'),
(96, 13, 'الجنينة'),
(97, 13, 'تندر'),
(98, 14, 'بور'),
(99, 14, 'الفولة'),
(100, 14, 'قولو'),
(101, 14, 'تلس'),
(102, 14, 'كتم'),
(103, 14, 'زالنجي'),
(104, 14, 'النهود'),
(105, 15, 'الجنينة'),
(106, 15, 'الميرق'),
(107, 15, 'كتم'),
(108, 15, 'تلس'),
(109, 15, 'سرف عمرة'),
(110, 15, 'بير كبرا'),
(111, 15, 'جبل مرة'),
(112, 16, 'زالنجي'),
(113, 16, 'القريشة'),
(114, 16, 'ديروط'),
(115, 16, 'سربا'),
(116, 16, 'تيسا'),
(117, 16, 'عقربا'),
(118, 16, 'ديم'),
(119, 17, 'عطبرة'),
(120, 17, 'شندي'),
(121, 17, 'بربر'),
(122, 17, 'الحصاحيصا'),
(123, 17, 'مدني'),
(124, 17, 'دلقو'),
(125, 17, 'كريمة'),
(126, 18, 'دنقلا'),
(127, 18, 'كريمة'),
(128, 18, 'وادي حلفا'),
(129, 18, 'مروي'),
(130, 18, 'الفولة'),
(131, 18, 'البرقيق'),
(132, 18, 'الشلالات'),
(133, 1, 'كافوري');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `status` enum('unread','read','replied','spam') NOT NULL DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `contact_requests`
--

CREATE TABLE `contact_requests` (
  `id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `book_owner_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `status` enum('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `exchange_messages`
--

CREATE TABLE `exchange_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `exchange_messages`
--

INSERT INTO `exchange_messages` (`id`, `sender_id`, `receiver_id`, `book_id`, `message`, `sent_at`) VALUES
(1, 16, 33, 58, 'I want this book', '2025-07-02 17:29:41');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(79, 'site_name', 'BookSwap', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(80, 'site_email', 'adl884405@gmail.com', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(81, 'items_per_page', '12', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(82, 'enable_registration', '1', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(83, 'enable_testimonials', '1', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(84, 'maintenance_mode', '0', '2025-06-27 06:57:33', '2025-07-02 14:03:44'),
(85, 'maintenance_message', 'site is locked for recon', '2025-06-27 06:57:33', '2025-07-02 14:03:44');

-- --------------------------------------------------------

--
-- Table structure for table `states`
--

CREATE TABLE `states` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `states`
--

INSERT INTO `states` (`id`, `name`) VALUES
(1, 'الخرطوم'),
(2, 'الجزيرة'),
(3, 'القضارف'),
(4, 'كسلا'),
(5, 'البحر الأحمر'),
(6, 'سنار'),
(7, 'النيل الأزرق'),
(8, 'النيل الأبيض'),
(9, 'شمال كردفان'),
(10, 'جنوب كردفان'),
(11, 'غرب كردفان'),
(12, 'شمال دارفور'),
(13, 'جنوب دارفور'),
(14, 'شرق دارفور'),
(15, 'غرب دارفور'),
(16, 'وسط دارفور'),
(17, 'نهر النيل'),
(18, 'الشمالية');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `rating` tinyint(1) NOT NULL CHECK (`rating` between 1 and 5),
  `testimonial` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `user_id`, `name`, `email`, `rating`, `testimonial`, `status`, `created_at`, `updated_at`) VALUES
(10, 16, 'ahmed', 'adl884405@gmail.com', 5, 'wow', 'approved', '2025-07-11 06:55:27', '2025-07-11 06:55:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `email` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `city_id` int(11) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `safety_disclaimer_acknowledged_at` datetime DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `phone`, `email`, `created_at`, `updated_at`, `city_id`, `profile_image`, `safety_disclaimer_acknowledged_at`, `is_admin`, `reset_token`, `reset_expires`) VALUES
(16, 'Ahmed Adil', '$2y$10$u6Z6t2hFARqsw/aWpMQPjObqkLOH1V3dceHvwJb.uQ2sv8ODAJIQ2', '0993820739', 'adl884405@gmail.com', '2025-06-24 22:47:50', '2025-07-11 07:47:10', 3, 'assets/profiles/profile_16.jpg', '2025-07-10 21:07:30', 1, NULL, NULL),
(23, 'Ahmed Omar', '$2y$10$vvEbzX6i3XGJBNAxbzJ89uv1TO6SLzQORLHErpvE7gVPntybOSPqO', '0117365069', 'ahmed.omar@gmail.com', '2025-06-29 11:17:29', '2025-06-29 16:40:40', 5, 'assets/profiles/profile_23_1751196350.jpg', NULL, 1, NULL, NULL),
(24, 'Abuther Imad', '$2y$10$52/6zdafqjTcCB1tlLXrGO5j19E9NmycXSPOH4y6n4XWl4R7PavUK', '0992223344', 'abuzar.imad@gmail.com', '2025-06-29 11:17:29', '2025-06-29 11:29:38', 13, 'assets/profiles/profile_24_1751196578.jpg', NULL, 1, NULL, NULL),
(25, 'Ahmed Mohamed', '$2y$10$uaMxeRX20EF9ap/DDN.X7.ftTYDiqcSbNpACXWugNUEXu3SwfNIQW', '0993334455', 'ahmed.mohamed@gmail.com', '2025-06-29 11:17:29', '2025-06-29 11:31:59', 20, 'assets/profiles/profile_25_1751196719.png', NULL, 1, NULL, NULL),
(27, 'Lina Hussain', '$2y$10$dPh2RFoNdLNG5U/qICnckOeqUcoYiYDFQz/yTXDNuCSMJhyrMAAF.', '0995556677', 'lina.hussein@gmail.com', '2025-06-29 11:17:29', '2025-06-29 13:29:35', 17, 'assets/profiles/profile_27_1751203775.jpg', NULL, 0, NULL, NULL),
(33, 'Bayan Shawgi', '$2y$10$Y3AZkcOJrn0Mh..EDwEXZeRRrFPNJKkcVfN3nFwSDXfIh.GD6aHxK', '0987954392', 'bayan.shawgi@gmail.com', '2025-06-29 11:34:44', '2025-07-10 19:08:05', 3, 'assets/profiles/profile_33_1751196913.png', '2025-07-10 21:08:05', 0, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_books_user_id` (`user_id`),
  ADD KEY `idx_books_status` (`status`),
  ADD KEY `idx_books_created_at` (`created_at`);

--
-- Indexes for table `book_categories`
--
ALTER TABLE `book_categories`
  ADD PRIMARY KEY (`book_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `state_id` (`state_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_requests`
--
ALTER TABLE `contact_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `requester_id` (`requester_id`),
  ADD KEY `book_owner_id` (`book_owner_id`),
  ADD KEY `book_id` (`book_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `exchange_messages`
--
ALTER TABLE `exchange_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD KEY `email` (`email`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `states`
--
ALTER TABLE `states`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `city_id` (`city_id`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_city_id` (`city_id`),
  ADD KEY `idx_reset_token` (`reset_token`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `cities`
--
ALTER TABLE `cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=134;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `contact_requests`
--
ALTER TABLE `contact_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `exchange_messages`
--
ALTER TABLE `exchange_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `states`
--
ALTER TABLE `states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `book_categories`
--
ALTER TABLE `book_categories`
  ADD CONSTRAINT `book_categories_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cities`
--
ALTER TABLE `cities`
  ADD CONSTRAINT `cities_ibfk_1` FOREIGN KEY (`state_id`) REFERENCES `states` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_requests`
--
ALTER TABLE `contact_requests`
  ADD CONSTRAINT `contact_requests_ibfk_1` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_requests_ibfk_2` FOREIGN KEY (`book_owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_requests_ibfk_3` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD CONSTRAINT `testimonials_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
