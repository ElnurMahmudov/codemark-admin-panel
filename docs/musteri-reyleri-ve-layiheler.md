# Müştəri rəyləri və layihələr üzrə icra planı

Eyni müştəri bir neçə rəy verə bilər. Hər aktiv rəy ümumi «Müştəri rəyləri» bölməsində bir dəfə görünəcək. Layihə səhifələrində isə görünmə hər rəy üçün ayrıca müəyyən ediləcək. Layihə seçilibsə, rəy yalnız həmin layihənin detalında görünəcək. Layihə boş qalıbsa və şirkət seçilibsə, rəy həmin şirkətin bütün dərc edilmiş layihələrində görünəcək. Layihə detalında şirkətin adı və onun digər dərc edilmiş işləri də göstəriləcək.

## 1. Rəy formasının tərkibi

Filament-də «Müştəri idarəetməsi» qrupuna «Müştəri rəyləri» resursu əlavə edilsin. Yeni model `Testimonial`, cədvəl `testimonials` olsun.

| Sahə | Admin panelində | Saxlanma və qayda |
|---|---|---|
| Adı | Bir sətirlik mətn | `author_name`. Rəyi verən şəxsin adı, məcburi. |
| Şirkət | Axtarışlı seçim | `customer_logo_id`. Mövcud «Müştərilər» siyahısından seçilir. Boş qala bilər. |
| Vəzifəsi | Bir sətirlik sərbəst mətn | `position`. Məsələn, «Founder at İfoam». Admin yazdığı ifadəni bütöv saxlayır. |
| Profil şəkli | Curator-dan şəkil seçimi və ya yükləmə | `avatar_media_id`. Müəllifin şəxsi şəkli üçün media əlaqəsi. |
| Reytinq | 1–5 ulduz seçimi | `rating`. Məcburi tam ədəd. 4 ulduz bazada `4` kimi saxlanır, saytda 4/5 göstərilir. |
| Rəyi | Çoxsətirli mətn sahəsi (textarea) | `body`. Adi mətn, abzaslar saxlanılır. |
| Sıra | Siyahıda sürükləyib sıralama | `order_column`. Yeni rəy 1-ci sıraya əlavə olunur. Əvvəlki rəylər öz aralarındakı sıralamaya uyğun 2-dən başlayır. |
| Aktiv / passiv | Keçid düyməsi | `is_active`. Yeni rəydə aktivdir. Admin saxlamadan əvvəl və ya redaktə zamanı dəyişə bilər. |
| Aid olduğu layihə | Təmizlənə bilən, axtarışlı seçim | `project_id`. İstəyə bağlıdır. Sahənin altında izah göstərilsin: «Layihəni boş saxlasanız, rəy seçdiyiniz şirkətin bütün dərc edilmiş layihələrində görünəcək». |

**Forma üçün təkliflər.** Mövcud saytın üç dilini nəzərə alaraq vəzifə və rəy mətni üçün AZ/EN/RU sahələri istifadə olunsun. Azərbaycan dilində hər ikisi məcburi olsun. EN və ya RU tərcüməsi çatışmayanda müvafiq sahə AZ dilində göstərilsin. Ad və şirkət adı bütün dillərdə eyni qalsın. Profil şəklini istəyə bağlı saxlamağı və şəkil olmayanda adın baş hərflərini göstərməyi təklif edirəm.

Əvvəl razılaşdırılmış «Aid olduğu layihə» seçimi göstərilən səkkiz sahəyə əlavə olunur. Bu funksiyanın ilk versiyası üçün başqa məzmun sahəsinə ehtiyac yoxdur.

## 2. Şirkət və layihə seçimi

Hər yeni rəy ayrıca ID ilə saxlanılsın. Eyni müəllif, şirkət və hətta eyni layihə üçün bir neçə rəy əlavə etmək mümkün olsun. Hər rəyin mətni, reytinqi, sırası və aktivliyi müstəqil idarə edilsin.

| Aktiv rəydə seçim | Ümumi rəylər | Layihə detalı |
|---|---|---|
| Heç biri seçilməyib | Müəllifin məlumatları ilə görünür | Heç bir layihədə görünmür |
| Yalnız şirkət seçilib | Şirkətin adı ilə görünür | Həmin şirkətin bütün dərc edilmiş layihələrində, o cümlədən sonradan dərc edilənlərdə görünür |
| Yalnız layihə seçilib | Müəllifin məlumatları ilə görünür | Seçilmiş layihədə görünür |
| Şirkət və ona aid layihə seçilib | Şirkətin adı ilə görünür | Yalnız seçilmiş layihədə görünür |

- Şirkət seçiləndə layihə siyahısı həmin şirkətin layihələri ilə məhdudlaşsın. Şirkət boşdursa, admin istənilən layihəni seçə bilsin. Layihə seçmək rəydəki şirkət sahəsini avtomatik doldurmasın.
- Hər iki sahə doludursa, server layihənin seçilmiş şirkətə aid olduğunu yoxlasın. Şirkət dəyişəndə əvvəlki layihə uyğunsuz olarsa, forma layihə seçimini təmizləsin və bunu adminə bildirsin. Layihənin öz müştərisi sonradan dəyişdirilirsə, uyğunsuz qalacaq rəylər saxlamadan əvvəl göstərilsin ki, admin əlaqələri düzəltsin.
- Passiv rəy bütün ictimai siyahılardan çıxarılsın. Rəyin bağlı olduğu layihə dərcdən çıxarılarsa, layihə seçimi qüvvədə qalsın. Bu müddətdə aktiv rəy yalnız ümumi bölmədə, layihə keçidi olmadan görünsün.
- Admin layihə seçimini təmizləyəndə və ya bağlı layihə silinəndə `project_id` boşalır. Aktiv rəydə şirkət seçilibsə, rəy həmin şirkətin bütün dərc edilmiş layihələrində görünməyə başlayır. Şirkət də boşdursa, rəy yalnız ümumi bölmədə qalır.
- Rəyi layihəyə bağlamaq və ya layihə seçimini təmizləmək üçün «Müştəri rəyləri» formasındakı «Aid olduğu layihə» sahəsindən istifadə olunur.

## 3. Layihələrdə «Müştəri» sahəsinə keçid

Hazırda layihə formasında `client` məcburi mətn sahəsidir. Layihə siyahısı və detal API-si həmin mətni qaytarır. Müştərinin etibarlı identifikatoru kimi mövcud `CustomerLogo` qeydinin ID-si istifadə edilsin.

1. `projects` cədvəlinə indeksli, keçid dövrü üçün boş qala bilən `customer_logo_id` xarici açarı əlavə edilsin. `CustomerLogo` ilə layihələr və rəylər arasında bir-çoxa əlaqələr qurulsun.
2. Mövcud `client` dəyərləri kənar boşluqlar təmizləndikdən sonra şirkət adları ilə müqayisə edilsin. Yalnız tək uyğunluq avtomatik bağlansın. Uyğunluğu olmayan və ya bir neçə namizədi olan layihələr köhnə adla işləməyə davam etsin. Admin üçün düzəldiləcək layihələrin kodu və mövcud adı siyahıya çıxarılsın. Köçürmə təkrar işə salınanda artıq seçilmiş əlaqələri qorusun.
3. Layihə formasındakı «Müştəri» mətn sahəsi axtarışlı şirkət seçiminə çevrilsin. Yeni layihə üçün seçim məcburi olsun. Köhnə, əlaqələndirilməmiş layihə redaktə ediləndə əvvəlki ad seçimə kömək üçün göstərilsin. Keçid dövründə seçim edilən zaman məcburi `client` sütununa da şirkət adı yazılsın.
4. Admin cədvəlində və ictimai API-də müştəri adı əlaqəli şirkətdən oxunsun. Hələ əlaqələndirilməyən layihədə saxlanmış `client` mətni göstərilsin. Layihə detalındakı çoxdilli «Müştəri / Client / Клиент» göstəricisi də varsa, ekranda eyni adı göstərsin. Digər əl ilə daxil edilmiş layihə göstəriciləri qorunsun.
5. Layihəyə bağlanmış şirkət silinmək istənəndə əvvəl layihələrin başqa şirkətə keçirilməsi tələb olunsun. Yalnız rəylərə bağlı şirkət silinərsə, rəylərdə şirkət əlaqəsi boşalsın. Şirkətin loqo siyahısında passiv edilməsi mövcud layihə və rəylərin görünməsini dəyişməsin.
6. Yeni layihə 1-ci sıraya əlavə edilsin. Əvvəlki layihələr öz aralarındakı sıralamaya uyğun 2-dən başlasın. Filament-də sıralama sürükləməklə dəyişdirilə bilər.

## 4. API və sayt

| Sorğu | Gözlənilən nəticə |
|---|---|
| `GET /api/v1/testimonials?locale=az` | Bütün aktiv rəylər adminin təyin etdiyi sıra ilə. Hər rəydə `id`, `authorName`, `company` (ID və ad, yaxud `null`), `position`, `avatarUrl`, `rating`, `body` və `project` (dərc edilmiş layihənin kodu, başlığı və seçilən dildə slug-u, yaxud `null`). |
| `GET /api/v1/projects?locale=az` | Mövcud cavab formatı saxlanılır. `client` əvvəlki kimi şirkət adını mətn şəklində qaytarır. |
| `GET /api/v1/projects/{code}?locale=az` | `testimonials` cari layihəyə seçilmiş aktiv rəyləri və bu layihənin şirkətinə aid layihə seçilməmiş aktiv rəyləri birlikdə qaytarır. `relatedProjects` eyni şirkətin digər dərc edilmiş layihələrini qaytarır. |

Layihənin rəyləri üçün iki uyğunluq şərti var. Rəyin `project_id` dəyəri cari layihənin ID-si ilə üst-üstə düşürsə, rəy həmin layihəyə aiddir. Rəyin `project_id` dəyəri boşdursa, şirkət üzrə uyğunluq yalnız cari layihənin `customer_logo_id` dəyəri dolu olduqda və rəydəki şirkət ID-si ilə üst-üstə düşdükdə yaranır. Hər iki halda yalnız aktiv rəylər qaytarılsın. Rəylər müəllifə və ya şirkətə görə birləşdirilmədən `order_column`, sonra `id` üzrə sıralansın.

Əlaqəli layihə kartı üçün mövcud layihə kodu, lokallaşdırılmış başlıq, slug və əsas şəkil kifayətdir. Cari layihə siyahıdan çıxarılsın, kartlar portfel sırası ilə göstərilsin. Cari layihənin şirkət əlaqəsi boşdursa, `relatedProjects` boş massiv olsun. Bu qayda eyniadlı şirkətlərin və köhnə layihələrin səhv qruplaşdırılmasının qarşısını alır.

Ümumi rəylər bölməsi yeni endpoint-dən oxusun. Rəy kartında vəzifə adminin daxil etdiyi kimi göstərilsin. Məsələn, «Founder at İfoam» ifadəsinə avtomatik şirkət adı artırılmasın. Layihə detalında müştəri adı `client` sahəsindən göstərilsin. «Müştəri rəyləri» və «Müştərinin digər layihələri» bölmələrinin hər biri yalnız öz siyahısı dolu olduqda görünsün. Əlaqəli layihəyə keçid baxılan dilin slug-undan qurulsun.

## 5. Tətbiq və yayıma çıxarma ardıcıllığı

1. **Baza və modellər.** Əlavə miqrasiyaları tətbiq etmək, xarici açarları və model əlaqələrini yaratmaq, mövcud müştəri adlarını uyğunlaşdırmaq. İlk buraxılışda köhnə `client` sütununu saxlamaq.
2. **Admin paneli.** Layihənin müştəri seçimini və «Müştəri rəyləri» üçün yaratma, redaktə, silmə və sıralama əməliyyatlarını hazırlamaq. Siyahıda müəllif, şirkət, layihə, reytinq və aktivlik görünsün. Yeni resurs mövcud rol və icazə mexanizminə daxil edilsin.
3. **API.** Rəylərin ümumi siyahısını və layihə detalının yeni sahələrini əlavə etmək. Müştəri, media və layihə məlumatlarını toplu yükləmək. Mövcud layihə kodu, lokallaşdırılmış slug və köhnə URL ilə açılışı yoxlamaq.
4. **Next.js.** Rəy kartını hər iki bölmədə istifadə etmək, layihə kartlarını detala qoşmaq. Rəy əlavə ediləndə, dəyişəndə, silinəndə və ya sıralananda ümumi rəylərin və layihə detallarının keşi yenilənsin. Yeniləmə rəyin həm əvvəlki, həm də yeni seçiminə uyğun bütün layihələri əhatə etsin. Şirkət adı və ya layihənin şirkəti, dərc statusu, yaxud slug-u dəyişəndə həmin məlumatı göstərən səhifələr də yenilənsin.
5. **Buraxılış.** Əvvəl geriyə uyğun baza və API dəyişikliklərini, sonra onları istifadə edən sayt hissəsini yayımlamaq. Əl ilə uyğunlaşdırılmalı layihələri nəzərdən keçirmək. Köhnə `client` sütununun yığışdırılmasına yalnız bütün layihələr əlaqələndirildikdən və layihə kodu/slug yaradılmasındakı istifadəsi yoxlanıldıqdan sonra ayrıca qərar vermək.

Laravel buraxılışında `php artisan migrate --force` və `php artisan app:sync-filament-permissions` işlədilsin. Admin panelində yeni rəy icazələri müvafiq rollara təyin edilsin. Əl ilə uyğunlaşdırılmalı qeydlər «Layihələr» cədvəlində «Əlaqələndirilməmiş müştərilər» filtri ilə görünür. Sayt dəyişiklikləri ayrıca `mahmudoff-digital` reposundan yayımlanır.

## 6. Qəbul yoxlamaları

| Ssenari | Gözlənilən nəticə |
|---|---|
| Portfeldə layihəsi olmayan müştəriyə aktiv rəy əlavə edilir | Rəy şirkət seçilsə də, boş qalsa da yalnız ümumi bölmədə görünür. |
| Eyni müştəri iki aktiv rəy verir. Birinci rəydə yalnız şirkət, ikincidə həmin şirkətin A layihəsi də seçilir | Ümumi bölmədə hər rəy bir dəfə görünür. A-da hər iki rəy, şirkətin B layihəsində yalnız birinci rəy görünür. Başqa şirkətin layihəsində heç biri görünmür. |
| Birinci rəy passiv edilir | Yalnız ikinci rəy aktiv qalır və ümumi bölmədə, eləcə də A-da görünür. B-də bu iki rəydən heç biri görünmür. |
| Şirkətin ümumi rəyi aktiv ikən həmin şirkətin yeni layihəsi dərc edilir | Rəyi redaktə etmədən yeni layihənin detalında da görmək olur. |
| Həm rəydə, həm də köhnə layihədə şirkət boşdur və rəy üçün layihə seçilməyib | Rəy yalnız ümumi bölmədə görünür. Boş şirkət dəyərləri layihə ilə uyğunluq yaratmır. |
| Eyni şirkətin A və B layihələri dərc edilib, C layihəsi qaralamadır | A-nın detalında yalnız B, B-nin detalında yalnız A çıxır. C ictimai siyahılarda görünmür. |
| Rəy A-ya bağlanır, sonra B-yə keçirilir | Rəy ümumi siyahıda bir dəfə qalır, A-dan çıxır və B-də görünür. Passiv ediləndə hər iki ictimai görünüşdən çıxır. |
| Rəydə bir şirkət və başqa şirkətin layihəsi göndərilir | Server saxlanmanı dayandırır və əlaqənin düzəldilməsini istəyir. |
| 4 ulduzlu rəy yazılır | Hər iki görünüşdə 4/5 göstərilir. Boş reytinq, 0, 6 və kəsr qiymətləri qəbul edilmir. |
| Admin rəylərin sırasını dəyişir | Ümumi bölmə və layihədəki rəylər eyni sıra qaydasına əməl edir. |
| Aktiv rəydə şirkət və A layihəsi seçilib. A əvvəl dərcdən çıxarılır, sonra silinir | A dərcdən çıxarılanda rəy yalnız ümumi bölmədə qalır. A silinib layihə əlaqəsi boşalanda rəy şirkətin qalan dərc edilmiş layihələrində də görünür. |
| Şirkətin adı dəyişir və ya köhnə layihənin adı uyğunlaşdırılmayıb | Bağlı layihələrdə yeni ad görünür. Uyğunlaşdırılmamış layihə köhnə adını saxlayır və ona ehtimalla başqa layihə bağlanmır. |
| EN tərcüməsi və ya profil şəkli yoxdur | Çatışmayan mətn AZ dilindən, şəkil əvəzinə müəllifin baş hərfləri göstərilir. |
