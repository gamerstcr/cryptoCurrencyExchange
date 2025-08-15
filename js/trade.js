$(document).ready(function() {
  // Обработка табов
  $('.book-tabs button').click(function() {
    // Убираем класс check у всех кнопок
    $('.book-tabs button').removeClass('check');
    // Добавляем класс check текущей кнопке
    $(this).addClass('check');
    
    // Скрываем все табы
    $('.tcci-body > div').removeClass('visible');
    // Показываем соответствующий таб
    $('.book-tab0' + ($(this).index() + 1)).addClass('visible');
  });

  // Обработка счетчика
  $('.ba-plus').click(function() {
    var amountElement = $('.ba-amount');
    var currentValue = parseFloat(amountElement.text());
    var newValue;
    
    // Определяем следующий шаг
    if (currentValue < 0.01) newValue = 0.01;
    else if (currentValue < 0.05) newValue = 0.05;
    else if (currentValue < 0.1) newValue = 0.1;
    else if (currentValue < 0.5) newValue = 0.5;
    else if (currentValue < 1) newValue = 1;
    else if (currentValue < 5) newValue = 5;
    else {
      // Если достигли максимума, добавляем класс disable
      $(this).addClass('disable');
      return;
    }
    
    amountElement.text(newValue.toFixed(2));
    // Убираем класс disable с кнопки минус, если он был
    $('.ba-minus').removeClass('disable');
  });

  $('.ba-minus').click(function() {
    var amountElement = $('.ba-amount');
    var currentValue = parseFloat(amountElement.text());
    var newValue;
    
    // Определяем предыдущий шаг
    if (currentValue > 5) newValue = 5;
    else if (currentValue > 1) newValue = 1;
    else if (currentValue > 0.5) newValue = 0.5;
    else if (currentValue > 0.1) newValue = 0.1;
    else if (currentValue > 0.05) newValue = 0.05;
    else if (currentValue > 0.01) newValue = 0.01;
    else {
      // Если достигли минимума, добавляем класс disable
      $(this).addClass('disable');
      return;
    }
    
    amountElement.text(newValue.toFixed(2));
    // Убираем класс disable с кнопки плюс, если он был
    $('.ba-plus').removeClass('disable');
  });

  // Инициализация кнопок при загрузке
  if (parseFloat($('.ba-amount').text()) <= 0.01) {
    $('.ba-minus').addClass('disable');
  }
});
$(document).ready(function() {
  function updateTradeProgress() {
    // Генерируем случайные значения (в сумме 100%)
    var upValue = Math.floor(Math.random() * 100);
    var downValue = 100 - upValue;
    
    // Обновляем проценты
    $('.tpb-up').text(upValue + '%');
    $('.tpb-down').text(downValue + '%');
    
    // Обновляем ширину линий прогресса
    $('.pl-up-line').css('width', upValue + '%');
    $('.pl-down-line').css('width', downValue + '%');
    
    // Обновляем класс цены в зависимости от значения
    var priceElement = $('.tcc-trade-price');
    if (upValue > 51) {
      priceElement.removeClass('down').addClass('up').attr('title', 'Last trade price (Up)');
    } else {
      priceElement.removeClass('up').addClass('down').attr('title', 'Last trade price (Down)');
    }
  }

  // Вызываем функцию сразу при загрузке
  updateTradeProgress();
  
  // Устанавливаем интервал обновления каждые 3 секунды
  setInterval(updateTradeProgress, 3000);
});
$(document).ready(function() {
  function initTabs() {
    const $tmtmColumn = $('.tmtm-column');
    const screenWidth = $(window).width();
    
    // Проверяем размер экрана
    if (screenWidth < 1460) {
      // Если блок с кнопками еще не существует - создаем его
      if ($tmtmColumn.find('.tmtm-head').length === 0) {
        const tabsHTML = `
          <div class="tmtm-head">
            <button class="tc-column-btn book check">Book</button>
            <button class="tc-column-btn trades">Trades</button>
          </div>
        `;
        $tmtmColumn.prepend(tabsHTML);
        
        // Устанавливаем обработчики событий
        $('.tc-column-btn.book').click(function() {
          $(this).addClass('check');
          $('.tc-column-btn.trades').removeClass('check');
          $('.tr-book').addClass('visible');
          $('.tr-trade').removeClass('visible');
        });
        
        $('.tc-column-btn.trades').click(function() {
          $(this).addClass('check');
          $('.tc-column-btn.book').removeClass('check');
          $('.tr-book').removeClass('visible');
          $('.tr-trade').addClass('visible');
        });
        
        // Устанавливаем начальное состояние
        $('.tr-book').addClass('visible');
        $('.tr-trade').removeClass('visible');
      }
    } else {
      // Если экран широкий - удаляем блок с кнопками если он есть
      $('.tmtm-head').remove();
      // Показываем оба блока
      $('.tr-book, .tr-trade').addClass('visible');
    }
  }

  // Инициализируем при загрузке
  initTabs();
  
  // Обновляем при изменении размера окна
  $(window).resize(function() {
    initTabs();
  });
});
$(document).ready(function() {
  // Обработка кликов по кнопкам табов
  $('.trade-tab-btn').click(function() {
    // Убираем класс check у всех кнопок
    $('.trade-tab-btn').removeClass('check');
    // Добавляем класс check текущей кнопке
    $(this).addClass('check');
    
    // Получаем тип таба из data-атрибута
    const tabType = $(this).data('type');
    
    // Скрываем все табы
    $('.tradeTab-item').removeClass('visible');
    // Показываем только нужный таб
    $(`.tradeTab-item[data-type="${tabType}"]`).addClass('visible');
  });

  // Инициализация по умолчанию (можно убрать, если HTML уже имеет классы)
  $('.trade-tab-btn.check').click();
});
$(document).ready(function() {
  // Исправляем опечатку в классе (clsas -> class) в HTML
  $('div[clsas="tmb-top-head"]').attr('class', 'tmb-top-head');
  
  // Обработчик кликов для кнопок табов
  $('.tmb-top-head .trade-tab-btn').on('click', function() {
    // 1. Управление классами кнопок
    $('.trade-tab-btn').removeClass('check');
    $(this).addClass('check');
    
    // 2. Получаем тип таба
    const tabType = $(this).data('type');
    const $topHead = $(this).closest('.tmb-top-head');
    
    // 3. Управление классом viewdrop
    if (tabType === 'trade-balance-tab' || tabType === 'trade-position-history-tab') {
      $topHead.removeClass('viewdrop');
    } else {
      $topHead.addClass('viewdrop');
    }
    
    console.log('Кнопка clicked:', tabType, 'Class viewdrop:', $topHead.hasClass('viewdrop'));
  });
  
  // Инициализация при загрузке
  const activeBtn = $('.trade-tab-btn.check');
  if (activeBtn.length) {
    activeBtn.trigger('click');
  }
  
  // Делегированное событие для выпадающего списка
  $('.treds-sort-list').on('click', function(e) {
    e.stopPropagation(); // Предотвращаем всплытие
    
    $('.treds-drop-list').toggleClass('open');
    $(this).toggleClass('active');
  });
  
  // Выбор элемента из списка
  $('.treds-drop-list li').on('click', function() {
    const text = $(this).text();
    $('.treds-sort-select span').text(text);
    $('.treds-drop-list').removeClass('open');
  });
  
  // Закрытие при клике вне элемента
  $(document).on('click', function() {
    $('.treds-drop-list').removeClass('open');
    $('.treds-sort-list').removeClass('active');
  });
});
 $(document).ready(function() {
  // Обработчик кликов на .trading-pair-select
  $(document).on('click', '.trading-pair-select', function(e) {
    e.stopPropagation();
    $('.trading-pair-cell').toggleClass('visible');
  });

  // Обработчик кликов по документу
  $(document).on('click', function(e) {
    // Проверяем, что клик был вне .trading-pair-select И вне .trading-pair-cell
    if (!$(e.target).closest('.trading-pair-select').length && 
        !$(e.target).closest('.trading-pair-cell').length) {
      $('.trading-pair-cell').removeClass('visible');
    }
  });

  // Дополнительно: закрываем при клике внутри .trading-pair-cell (если нужно)
  $(document).on('click', '.trading-pair-cell', function(e) {
    e.stopPropagation();
    // Здесь можно добавить логику для кликов внутри открытого блока
  });
});
function tradeDropTabs() {
  // Обработчик кликов по кнопкам табов
  $('.tabs__row .tab-item-btn').on('click', function() {
    // Убираем класс active у всех кнопок
    $('.tab-item-btn').removeClass('active');
    // Добавляем класс active текущей кнопке
    $(this).addClass('active');
    
    // Получаем тип таба из data-атрибута
    const tabType = $(this).data('type');
    
    // Скрываем все табы (убираем класс visible)
    $('.tab-article').removeClass('visible');
    // Показываем только нужный таб
    $(`.tab-article[data-type="${tabType}"]`).addClass('visible');
  });
}

// Вызываем функцию при загрузке документа
$(document).ready(function() {
  tradeDropTabs();
  
  // Инициализация по умолчанию (можно убрать, если HTML уже имеет правильные классы)
  $('.tab-item-btn.active').trigger('click');
});
function initTatTabs() {
  // Обработчик кликов по кнопкам табов
  $('.tat__tab-btn').on('click', function() {
    // Убираем класс check у всех кнопок
    $('.tat__tab-btn').removeClass('check');
    // Добавляем класс check текущей кнопке
    $(this).addClass('check');
    
    // Получаем тип таба из data-атрибута
    const tabType = $(this).data('type');
    
    // Скрываем все табы (убираем класс visible)
    $('.tat-tab-article').removeClass('visible');
    // Показываем только нужный таб
    $(`.tat-tab-article[data-type="${tabType}"]`).addClass('visible');
  });
}

// Вызываем функцию при загрузке документа
$(document).ready(function() {
  initTatTabs();
});
document.addEventListener('DOMContentLoaded', function() {
  // Инициализируем все ползунки на странице
  document.querySelectorAll('.tat-change-line').forEach(initSlider);
  
  function initSlider(slider) {
    const dot = slider.querySelector('.change-dot');
    const line = slider.querySelector('.tatc-line');
    const fill = slider.querySelector('.changer-line');
    const dots = slider.querySelectorAll('.tatc-dot');
    
    const steps = [0, 25, 50, 75, 100];
    let isDragging = false;

    // Инициализация позиции
    updatePosition(50); // Начальная позиция 50%

    // Обработчики для точек
    dots.forEach((dotElem, index) => {
      dotElem.addEventListener('click', function(e) {
        e.stopPropagation(); // Предотвращаем срабатывание клика на линии
        updatePosition(steps[index]);
      });
      
      // Добавляем курсор pointer для точек
      dotElem.style.cursor = 'pointer';
    });

    // Начало перетаскивания
    dot.addEventListener('mousedown', function(e) {
      isDragging = true;
      dot.style.cursor = 'grabbing';
      e.preventDefault();
    });

    // Перетаскивание
    document.addEventListener('mousemove', function(e) {
      if (!isDragging) return;
      
      const rect = line.getBoundingClientRect();
      let percent = ((e.clientX - rect.left) / rect.width) * 100;
      percent = Math.max(0, Math.min(100, percent));
      
      updatePosition(percent);
    });

    // Конец перетаскивания
    document.addEventListener('mouseup', function() {
      if (isDragging) {
        isDragging = false;
        dot.style.cursor = 'grab';
        snapToStep();
      }
    });

    // Клик по линии
    line.addEventListener('click', function(e) {
      if (e.target === dot || Array.from(dots).includes(e.target)) return;
      
      const rect = line.getBoundingClientRect();
      const percent = ((e.clientX - rect.left) / rect.width) * 100;
      snapToPosition(percent);
    });

    function snapToStep() {
      const current = parseFloat(dot.style.left);
      snapToPosition(current);
    }

    function snapToPosition(percent) {
      const nearest = steps.reduce((prev, curr) => 
        Math.abs(curr - percent) < Math.abs(prev - percent) ? curr : prev
      );
      updatePosition(nearest);
    }

    function updatePosition(percent) {
      dot.style.left = `${percent}%`;
      fill.style.width = `${percent}%`;
      
      dots.forEach((dotElem, index) => {
        const dotPos = steps[index];
        if (dotPos <= percent) {
          dotElem.style.background = '#4c94ff';
          dotElem.style.borderColor = '#4c94ff';
        } else {
          dotElem.style.background = '#0e0f14';
          dotElem.style.borderColor = '#383a45';
        }
      });
    }
  }
});
$(document).ready(function() {
  // Обработка клика на кнопках Buy/Sell
  $('.trade-buy, .trade-sell').click(function() {
    // Удаляем класс check у всех кнопок и добавляем только к нажатой
    $('.trade-buy, .trade-sell').removeClass('check');
    $(this).addClass('check');
    
    // Получаем текст нажатой кнопки (Buy или Sell)
    const action = $(this).text().trim();
    
    // Меняем текст и класс у #tatb-button
    $('#tatb-button')
      .text(action)
      .removeClass('buy sell') // Удаляем предыдущие классы
      .addClass(action.toLowerCase()); // Добавляем новый класс (buy/sell)
  });
  
  // Инициализация: выбираем Buy по умолчанию
  $('.trade-buy').addClass('check');
  $('#tatb-button').addClass('buy');
});
$(document).ready(function() {
  let lastWindowSize = $(window).width();
  const $actionTable = $('.trade-action-table');
  const $sidebar = $('.trade-sidebar');
  const $tmtmBody = $('.tmtm-body');
  
  function moveActionTable() {
    const currentWidth = $(window).width();
    
    // Проверяем, изменился ли размер достаточно сильно
    if ((lastWindowSize < 1100 && currentWidth >= 1100) || 
        (lastWindowSize >= 1100 && currentWidth < 1100)) {
      
      if (currentWidth < 1100 && $actionTable.parent().is($sidebar)) {
        $actionTable.detach().insertAfter($tmtmBody);
      } else if (currentWidth >= 1100 && !$actionTable.parent().is($sidebar)) {
        $actionTable.detach().appendTo($sidebar);
      }
      
      lastWindowSize = currentWidth;
    }
  }

  moveActionTable();
  $(window).resize(moveActionTable);
});