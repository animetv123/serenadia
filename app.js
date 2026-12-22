const translations = {
  en: {
    home:"Home",search:"Search",notifications:"Notifications",profile:"Profile",
    independent:"Independent anime industry signal",desk:"THE SERENADIA DESK",latest:"Latest signals",
    chronological:"CHRONOLOGICAL",intro:"A considered view of announcements and developments across the anime industry.",
    recent:"RECENT UPDATES",newest:"NEWEST FIRST",announcement:"ANNOUNCEMENT",update:"UPDATE",
    reported:"REPORTED",unconfirmed:"UNCONFIRMED",sampleTitle1:"A new season of industry announcements begins",
    sampleText1:"This is a preview post showing how official updates will appear on Serenadia. Published items will include clear sourcing and an editorial verification label.",
    visualPlaceholder:"OFFICIAL VISUAL<br>WILL APPEAR HERE",source:"SOURCE",editorial:"Serenadia Editorial Desk",
    imageSource:"IMAGE SOURCE",notProvided:"Not provided",share:"Share",viewDiscussion:"VIEW DISCUSSION",
    sampleTitle2:"Project tracking and production notes",sampleText2:"A second sample card demonstrates the more compact presentation for updates without an attached visual.",
    principle:"OUR PRINCIPLE",principleText:"Clarity before noise.<br>Sources before speculation.",footer:"INDEPENDENT BY DESIGN"
  },
  fa: {
    home:"خانه",search:"جست‌وجو",notifications:"اعلان‌ها",profile:"پروفایل",
    independent:"رسانه مستقل صنعت انیمه",desk:"اتاق تحریریه سرنادیا",latest:"تازه‌ترین رویدادها",
    chronological:"بر اساس زمان انتشار",intro:"نگاهی دقیق و روشن به اطلاعیه‌ها و تحولات صنعت انیمه.",
    recent:"تازه‌ترین به‌روزرسانی‌ها",newest:"جدیدترین در ابتدا",announcement:"اطلاعیه",update:"به‌روزرسانی",
    reported:"گزارش‌شده",unconfirmed:"تأییدنشده",sampleTitle1:"آغاز فصل تازه‌ای از اطلاعیه‌های صنعت انیمه",
    sampleText1:"این یک پست نمونه برای نمایش شیوه انتشار به‌روزرسانی‌ها در سرنادیاست. پست‌های واقعی همراه با منبع روشن و برچسب وضعیت اعتبار منتشر می‌شوند.",
    visualPlaceholder:"تصویر رسمی<br>در این بخش قرار می‌گیرد",source:"منبع محتوا",editorial:"تحریریه سرنادیا",
    imageSource:"منبع تصویر",notProvided:"ارائه نشده",share:"اشتراک‌گذاری",viewDiscussion:"مشاهده گفتگو",
    sampleTitle2:"پیگیری پروژه‌ها و یادداشت‌های تولید",sampleText2:"این کارت نمونه، نمایش فشرده‌تر به‌روزرسانی‌هایی را نشان می‌دهد که تصویر ضمیمه ندارند.",
    principle:"اصل ما",principleText:"شفافیت، پیش از هیاهو.<br>منبع، پیش از گمانه‌زنی.",footer:"مستقل در طراحی و نگاه"
  }
};
const toggle = document.getElementById("languageToggle");
let language = "en";
function setLanguage(next) {
  language = next;
  document.documentElement.lang = next;
  document.body.dir = next === "fa" ? "rtl" : "ltr";
  document.querySelectorAll("[data-i18n]").forEach(el => {
    const value = translations[next][el.dataset.i18n];
    if (value) el.innerHTML = value;
  });
  toggle.textContent = next === "en" ? "فارسی" : "English";
}
toggle.addEventListener("click", () => setLanguage(language === "en" ? "fa" : "en"));
