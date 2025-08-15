function removeLabel(){
    // Находим элемент по XPath-пути
    var translateSpan = document.evaluate(
        '//*[@id="google_translate_element"]/div/span',
        document,
        null,
        XPathResult.FIRST_ORDERED_NODE_TYPE,
        null
    ).singleNodeValue;

    // Удаляем элемент span
    if (translateSpan) {
        translateSpan.remove();
    }

    // Находим элемент по XPath-пути
    var translateElement = document.evaluate(
        '//*[@id="google_translate_element"]/div/text()',
        document,
        null,
        XPathResult.FIRST_ORDERED_NODE_TYPE,
        null
    ).singleNodeValue;

    // Удаляем текстовое содержимое
    if (translateElement) {
        translateElement.nodeValue = '';
    }
    
    // удаляем лишние стили gstatic
    $('link').each(function() {
        var href = $(this).attr('href');
        // Проверяем, содержит ли URL ссылки www.gstatic.com
        if (href && href.indexOf('www.gstatic.com') !== -1) {
            // Удаляем элемент link
            $(this).remove();
        }
    });
}

function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en', // Устанавливаем язык страницы по умолчанию как русский
        includedLanguages: 'en,ro,kk,uk,es,de,it,fr,zh-CN,ja,ru,pt,hi,ar,tr,pl,nl,ko,vi,id,th',
        layout: google.translate.TranslateElement.FloatPosition.TOP_LEFT
    }, 'google_translate_element');

    // Добавляем обработчик выбора языка
    var select = document.querySelector('.goog-te-combo');
    select.addEventListener('change', function () {
        var targetLanguage = select.value;
        removeLabel();
    });
    
    // Устанавливаем позицию виджета как фиксированную
    var widgetElement = document.querySelector('.goog-te-banner-frame');
    if (widgetElement) {
        widgetElement.style.position = 'fixed';
    }

    removeLabel();
}

function setGoogleTranslateLanguage(languageCode) {
  // Найти элемент <select> для выбора языка
  var selectElement = document.querySelector('.goog-te-combo');
  
  if (selectElement) {
    // Установить выбранный язык
    selectElement.value = languageCode;
    
    // Создать событие 'change'
    var event = new Event('change', { bubbles: true });
    
    // Отправить событие на элемент
    selectElement.dispatchEvent(event);
  } else {
    console.error('Element .goog-te-combo not found.');
  }
}

function getQueryParam(param) {
    // Получить параметры строки запроса
    var urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
}

function waitForGoogleTranslateCombo(callback) {
    const interval = setInterval(() => {
        const select = document.querySelector('.goog-te-combo');
        if (select && select.options.length >= 21) {
            clearInterval(interval);
            callback(select);
        }
    }, 100);
}

function setGoogleTranslateLanguage(languageCode) {
    waitForGoogleTranslateCombo(function(select) {

        // Найти элемент <select> для выбора языка
        var selectElement = document.querySelector('.goog-te-combo');

        if (selectElement) {
            // Установить выбранный язык
            selectElement.value = languageCode;

            // Создать событие 'change'
            var event = new Event('change', {
                bubbles: true
            });

            // Отправить событие на элемент
            selectElement.dispatchEvent(event);

            localStorage.setItem('userLanguage', languageCode);
        } else {
            console.error('Element .goog-te-combo not found.');
        }

    });
}

document.addEventListener('DOMContentLoaded', function() {
    browserLanguage = initializeTranslation();
  
    console.log("lang "+browserLanguage+" set");
});

function getLanguageNameByCode(code) {
  switch (code) {
    case 'en': return 'English';
    case 'ro': return 'Romanian';
    case 'kk': return 'Kazakh';
    case 'uk': return 'Ukrainian';
    case 'es': return 'Spanish';
    case 'de': return 'German';
    case 'it': return 'Italian';
    case 'fr': return 'French';
    case 'zh-CN': return 'Chinese (Simplified)';
    case 'ja': return 'Japanese';
    case 'ru': return 'Russian';
    case 'pt': return 'Portuguese';
    case 'hi': return 'Hindi';
    case 'ar': return 'Arabic';
    case 'tr': return 'Turkish';
    case 'pl': return 'Polish';
    case 'nl': return 'Dutch';
    case 'ko': return 'Korean';
    case 'vi': return 'Vietnamese';
    case 'id': return 'Indonesian';
    case 'th': return 'Thai';
    default: return 'Unknown Language';
  }
}

function setSelectedLanguage(code){
    var languageName = getLanguageNameByCode(code);

    console.log("Lang: "+languageName);

    $("#currenLanguage").html(languageName);
}

function populateCustomLanguageDropdown(select) {
    const customList = document.querySelector('.settingsLangs-drop');
    if (!customList) return;

    // Очистка текущего списка
    customList.innerHTML = '';

    // Добавляем вручную английский язык в начало
    const manualLangCode = 'en';
    const manualLangName = 'English';

    const liEnglish = document.createElement('li');
    const spanEnglish = document.createElement('span');
    spanEnglish.textContent = manualLangName;
    liEnglish.appendChild(spanEnglish);

    liEnglish.addEventListener('click', () => {
        select.value = manualLangCode;
        select.dispatchEvent(new Event('change', { bubbles: true }));

        const currentLang = document.querySelector('.selectLang span');
        if (currentLang) currentLang.textContent = manualLangName;

        localStorage.setItem('userLanguage', manualLangCode);
    });

    customList.appendChild(liEnglish);

    // Перебираем все option, кроме первого ("Выбрать язык")
    for (let i = 0; i < select.options.length; i++) {
        const option = select.options[i];

        if (option.text.trim().toLowerCase() === 'выбрать язык') continue;

        const langName = option.text;
        const langCode = option.value;

        // Если английский уже есть в списке, пропускаем, чтобы не дублировать
        if (langCode === manualLangCode) continue;

        const li = document.createElement('li');
        const span = document.createElement('span');
        span.textContent = langName;
        li.appendChild(span);

        li.addEventListener('click', () => {
            select.value = langCode;
            select.dispatchEvent(new Event('change', { bubbles: true }));

            setSelectedLanguage(langCode);

            localStorage.setItem('userLanguage', langCode);
        });

        customList.appendChild(li);
    }
}


function initializeTranslation() {
    // Определить язык браузера, если параметр 'ref' отсутствует
    var userLanguage = localStorage.getItem('userLanguage');

    if(!userLanguage){
        userLanguage = "en";
    }

    setSelectedLanguage(userLanguage);
    
    setGoogleTranslateLanguage(userLanguage);

    return userLanguage;
}

document.addEventListener('DOMContentLoaded', function () {
    waitForGoogleTranslateCombo(function(select) {
        populateCustomLanguageDropdown(select);
    });
});