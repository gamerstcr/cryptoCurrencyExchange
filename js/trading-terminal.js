 $(document).ready(function() {
  const $pnList = $('.pn-list');
  const $pnlSelected = $('.pnl-selected');
  const $pnlDrop = $('.pnl-drop');
  $pnList.on('click', function(e) {
    e.stopPropagation();
    $(this).toggleClass('visible');
  });
  $pnlDrop.on('click', 'li', function() {
    $pnlSelected.text($(this).text());
    $pnList.removeClass('visible');
  });
  $(document).on('click', function() {
    $pnList.removeClass('visible');
  });
  $pnlDrop.on('click', function(e) {
    e.stopPropagation();
  });
});

$(document).on('click', '.nt-btn', function() {
  $('.nt-btn').removeClass('check');
  $(this).addClass('check');
});

$(document).ready(function() {
  $('.pm-selected button').click(function() {
    $('.pm-selected button').removeClass('checked');
    $(this).addClass('checked');
    const isOverview = $(this).hasClass('a-overview');
    $('.account-body').toggleClass('visible', isOverview);
    $('.performance-body').toggleClass('visible', !isOverview);
  });
});

$('.stats-resize').on('click', function() {
  $(this).toggleClass('check');
  $('.account-body').toggleClass('column', $(this).hasClass('check'));
});

$(document).ready(function() {
  $('#action-hide').on('click', function() {
    const $btn = $(this);
    $btn.toggleClass('check');
    const isHidden = $btn.hasClass('check');
    $('.make-hide').each(function() {
      const $block = $(this);
      isHidden ? $block.data('original-text', $block.text()).text('*'.repeat($block.text().length)) : $block.text($block.data('original-text'));
    });
    if (isHidden) {
      $('.balance-profit').slideUp(0);
    } else {
      $('.balance-profit').slideDown(0);
    }
  });
});

$(document).ready(function() {
  $('.ps-header').on('click', function() {
    $(this).toggleClass('slim');
    $('.portfolio-sidebar .ps-list').stop().slideToggle(300);
  });
});

$(document).ready(function() {
  $(document).on('click', '.portfolio-tabs button', function() {
    const tabType = $(this).data('type');
    $('.portfolio-tabs button').removeClass('check');
    $(this).addClass('check');
    $('.ptg-tab-item').stop(true, true).filter(`[data-type="${tabType}"]`).fadeIn(0).addClass('visible').siblings('.ptg-tab-item').fadeOut(0).removeClass('visible');
  });
  $('.portfolio-tabs button.check').click();
});

$(document).ready(function() {
  $('.close-clue').on('click', function() {
    $(this).closest('.clue-cell').remove();
  });
  $(document).on('click', '.close-clue', function() {
    $(this).closest('.clue-cell').fadeOut(300, function() {
      $(this).remove();
    });
  });
});

function initBalanceTabs() {
  $(document).on('click', '.balances-tabs button', function() {
    const tabType = $(this).data('type');
    $('.balances-tabs button').removeClass('check');
    $(this).addClass('check');
    $('.btb-item').stop(true, true).filter(`[data-type="${tabType}"]`).fadeIn(0).addClass('visible').siblings('.btb-item').fadeOut(0).removeClass('visible');
  });
  $('.balances-tabs button.check').trigger('click');
}

$(document).ready(initBalanceTabs);

function togglePtableList() {
  const $nav = $(this).closest('.ptable-nav');
  const $existingList = $nav.find('.ptable-list');
  if ($existingList.length) {
    $existingList.remove();
  } else {
    const listHTML = `
      <ul class="ptable-list">
        <li><button class="lend"><i></i>Lend</button></li>
        <li><button class="borrow"><i></i>Borrow</button></li>
        <li><button class="transfer-in"><i></i>Transfer in</button></li>
        <li><button class="transfer-out"><i></i>Transfer out</button></li>
      </ul>`;
    $nav.append(listHTML);
    $nav.find('.ptable-list button').on('click', handleListActions);
  }
}

function handleListActions() {
  const $list = $(this).closest('.ptable-list');
  $list.remove();
  if ($(this).hasClass('transfer-in')) {
    $('.modal').addClass('visible');
    $('.modal-deposit').addClass('visible');
  } else if ($(this).hasClass('transfer-out')) {
    $('.modal').addClass('visible');
    $('.modal-withdraw').addClass('visible');
  }
}

function closeAllModals() {
  $('.modal').removeClass('visible');
  $('.modal-deposit, .modal-withdraw').removeClass('visible');
}

$(document).ready(function() {
  $('.ptable-more').on('click', function(e) {
    e.stopPropagation();
    togglePtableList.call(this);
  });
  $(document).on('click', function() {
    $('.ptable-list').remove();
  });
  $(document).on('click', '.ptable-nav', function(e) {
    e.stopPropagation();
  });
  $('.modal-close').on('click', closeAllModals);
});

function toggleDropdown() {
  const $body = $(this).closest('.mic__body');
  $body.toggleClass('visible');
  $body.find('.mic-drop-list').toggleClass('visible');
  $('.mic__body').not($body).removeClass('visible').find('.mic-drop-list').removeClass('visible');
}

function selectDropdownItem() {
  const $li = $(this);
  const $body = $li.closest('.mic__body');
  const $selectedSpan = $body.find('.mic__selected > span:first');
  const $selectedAmount = $body.find('.mic__selected .mic__amount');
  $selectedSpan.text($li.contents().filter(function() {
    return this.nodeType === 3;
  }).text().trim());
  const $liAmount = $li.find('.mic__amount');
  if ($liAmount.length && $selectedAmount.length) {
    $selectedAmount.text($liAmount.text());
  }
  closeAllDropdowns();
}

function closeAllDropdowns() {
  $('.mic__body').removeClass('visible').find('.mic-drop-list').removeClass('visible');
}

$(document).ready(function() {
  $('.mic__selected').on('click', 'span', toggleDropdown);
  $('.mic-drop-list').on('click', 'li', selectDropdownItem);
  $(document).on('click', function(e) {
    if (!$(e.target).closest('.modal-item-cell').length) {
      closeAllDropdowns();
    }
  });
  $('.mic-drop-list').on('click', function(e) {
    e.stopPropagation();
  });
});

function pasteFromClipboard(textarea) {
  if (navigator.clipboard && navigator.clipboard.readText) {
    navigator.clipboard.readText().then(text => {
      $(textarea).val(text).trigger('input');
    }).catch(error => {
      console.error('Ошибка:', error);
      fallbackPaste(textarea);
    });
  } else {
    fallbackPaste(textarea);
  }
}

function fallbackPaste(textarea) {
  $(textarea).focus();
  try {
    document.execCommand('paste');
  } catch (e) {
    alert('Используйте Ctrl+V для вставки. Браузер ограничивает прямой доступ к буферу.');
  }
}

$('#past__adress').click(function() {
  pasteFromClipboard($('.mic__adress')[0]);
});

$('.close-modal').on('click', function() {
  $('.modal,.modal__container,.modal-subaccount').removeClass('visible');
  $('body').removeClass('hidden');
});

$('.ptable-withdraw').on('click', function() {
  $('.modal,.modal-withdraw').toggleClass('visible');
  $('body').toggleClass('hidden');
});

function initModalTabs() {
  $('.modal__container').on('click', '.external, .subaccounts', function() {
    const $button = $(this);
    const $modal = $button.closest('.modal__container');
    $modal.find('.external, .subaccounts').removeClass('select');
    $button.addClass('select');
    $modal.find('.external-tab, .subaccounts-tab').removeClass('visible');
    if ($button.hasClass('external')) {
      $modal.find('.external-tab').addClass('visible');
    } else {
      $modal.find('.subaccounts-tab').addClass('visible');
    }
  });
  $('.modal__container').each(function() {
    const $modal = $(this);
    $modal.find('.external').addClass('select');
    $modal.find('.subaccounts-tab').removeClass('visible');
    $modal.find('.external-tab').addClass('visible');
  });
}

$(document).ready(initModalTabs);

$(document).ready(function() {
  $(document).on('click', '.mic-select-crypto', function() {
    $(this).closest('.modal__body').addClass('visible-crypto');
  }).on('click', '.mscb-back', function() {
    $(this).closest('.modal__body').removeClass('visible-crypto');
  });
});

$('.ptable-deposit,.cash-deposit-btn').on('click', function() {
  $('.modal,.modal-deposit').toggleClass('visible');
  $('body').toggleClass('hidden');
});

function copyAddressToClipboard() {
  const textToCopy = $('.qr-adress').text().trim();
  const $tempInput = $('<textarea>');
  $('body').append($tempInput);
  $tempInput.val(textToCopy).select();
  try {
    document.execCommand('copy');
    showCopyNotification('Адрес скопирован!');
  } catch (err) {
    showCopyNotification('Ошибка копирования', true);
  } finally {
    $tempInput.remove();
  }
}

function showCopyNotification(message, isError = false) {
  const $notification = $('<div class="copy-notification">' + message + '</div>');
  $('body').append($notification);
  setTimeout(() => {
    $notification.fadeOut(300, () => $notification.remove());
  }, 2000);
}

$(document).ready(function() {
  $('.copy-adress').on('click', copyAddressToClipboard);
  $(document).on('click', '.copy-adress', copyAddressToClipboard);
});

function toggleModals(show) {
  const $modals = $('.modal, .modal-subaccount');
  if (show) {
    $modals.fadeIn(300).addClass('visible');
  } else {
    $modals.fadeOut(300).removeClass('visible');
  }
}

$('.ps-button.add').on('click', function() {
  $('.modal,.modal-subaccount').toggleClass('visible');
  $('body').toggleClass('hidden');
});

$(document).ready(function() {
  $(document).on('click', '.ps-action.more', function(e) {
    e.stopPropagation();
    var parent = $(this).closest('.ps-button');
    if (parent.find('.ptable-list').length > 0) {
      return;
    }
    var list = $('<ul class="ptable-list"><li><button class="transfer-in"><i></i>Transfer in</button></li><li><button class="transfer-out"><i></i>Transfer out</button></li></ul>');
    parent.append(list);
  });
  $(document).on('click', '.ptable-list button', function(e) {
    e.stopPropagation();
    $(this).closest('.ptable-list').remove();
    if ($(this).hasClass('transfer-in')) {
      $('.modal').addClass('visible');
      $('.modal-deposit').addClass('visible');
    } else if ($(this).hasClass('transfer-out')) {
      $('.modal').addClass('visible');
      $('.modal-withdraw').addClass('visible');
    }
  });
  $(document).on('click', function(e) {
    if (!$(e.target).closest('.ps-action.more').length && !$(e.target).closest('.ptable-list').length) {
      $('.ptable-list').remove();
    }
  });
});

$(document).ready(function() {
  $(document).on('click', '.user-name', function(e) {
    e.stopPropagation();
    var dropNav = $(this).closest('.user-menu').find('.user__drop-nav');
    dropNav.toggleClass('visible');
    $('.user__drop-nav').not(dropNav).removeClass('visible');
  });
  $(document).on('click', function(e) {
    if (!$(e.target).closest('.user-name').length && !$(e.target).closest('.user__drop-nav').length) {
      $('.user__drop-nav').removeClass('visible');
    }
  });
  $(document).on('click', '.user__drop-nav', function(e) {
    e.stopPropagation();
  });
});

$(document).ready(function() {
  $('.transfers-tabs button').on('click', function() {
    var tabType = $(this).data('type');
    $('.transfers-tabs button').removeClass('check');
    $(this).addClass('check');
    $('.ttb-item').removeClass('visible');
    $('.ttb-item[data-type="' + tabType + '"]').addClass('visible');
  });
});

$(document).ready(function() {
  function switchTabs(tabButtonsContainer, tabContentContainer, tabItemClass) {
    $(tabButtonsContainer + ' button').on('click', function() {
      var tabType = $(this).data('type');
      $(tabButtonsContainer + ' button').removeClass('check');
      $(this).addClass('check');
      $(tabContentContainer + ' ' + tabItemClass).removeClass('visible');
      $(tabContentContainer + ' ' + tabItemClass + '[data-type="' + tabType + '"]').addClass('visible');
    });
  }
  switchTabs('.transfers-tabs', '.transfers-boy-tabs', '.ttb-item');
  switchTabs('.traders-tabs', '.transfers-boy-tabs', '.trb-item');
});

$(document).ready(function() {
  function initTredsSortList() {
    const $sortList = $('.treds-sort-list');
    const $selectSpan = $('.treds-sort-select span');
    const $dropList = $('.treds-drop-list');
    $('.treds-sort-select').on('click', function(e) {
      e.stopPropagation();
      $sortList.toggleClass('visible');
    });
    $dropList.on('click', 'li', function() {
      $dropList.find('li').removeClass('selected');
      $(this).addClass('selected');
      const selectedText = $(this).find('span').text();
      $selectSpan.text(selectedText);
      $sortList.removeClass('visible');
    });
    $(document).on('click', function(e) {
      if (!$(e.target).closest('.treds-sort-list').length) {
        $sortList.removeClass('visible');
      }
    });
  }

  function handleTabsVisibility() {
    $('[data-type="open-orders-tab"], [data-type="conditional-tab"]').on('click', function() {
      $('.treds-sort-list').removeClass('view');
    });
    $('[data-type="fils-tab"], [data-type="order-history-tab"]').on('click', function() {
      $('.treds-sort-list').addClass('view');
    });
  }

  initTredsSortList();
  handleTabsVisibility();
});

$(document).ready(function() {
  function initOrderCopyMenus() {
    $(document).on('click', '.order-story-more', function(e) {
      e.stopPropagation();
      e.preventDefault();
      const $cell = $(this).closest('.adress-order-cell');
      const orderId = $cell.attr('data-order');
      $('.ptable-list').remove();
      if ($cell.find('.ptable-list').length) {
        return;
      }
      $cell.append(`
        <ul class="ptable-list">
          <li><button class="copy-id" data-order="${orderId}"><i></i>Copy Order ID</button></li>
        </ul>
      `);
    });
    $(document).on('click', '.copy-id', function(e) {
      e.stopPropagation();
      e.preventDefault();
      const orderId = $(this).attr('data-order');
      copyToClipboard(orderId);
      $(this).closest('.ptable-list').remove();
    });
    $(document).on('click', function() {
      $('.ptable-list').remove();
    });
  }

  function copyToClipboard(text) {
    const $temp = $('<textarea>');
    $('body').append($temp);
    $temp.val(text).select();
    try {
      document.execCommand('copy');
      showNotification('Copied: ' + text);
    } catch (err) {
      showNotification('Failed to copy');
      console.error('Copy error:', err);
    } finally {
      $temp.remove();
    }
  }

  function showNotification(message) {
    const $notification = $('<div class="copy-notification">' + message + '</div>');
    $('body').append($notification);
    setTimeout(() => {
      $notification.fadeOut(() => $notification.remove());
    }, 2000);
  }

  initOrderCopyMenus();
});

function initSearchDropToggle() {
  const $searchFormInput = $('.search__form input');
  const $searchDrop = $('.search__drop');
  $searchFormInput.on('click', function(e) {
    e.stopPropagation();
    $searchDrop.addClass('visible');
  });
  $(document).on('click', function(e) {
    if (!$(e.target).closest('.search__form').length) {
      $searchDrop.removeClass('visible');
    }
  });
  $searchDrop.on('click', function(e) {
    e.stopPropagation();
  });
}

$(document).ready(function() {
  initSearchDropToggle();
});

function initSearchDropTabs() {
  $('.sd-tab').on('click', function() {
    $('.sd-tab').removeClass('active');
    $(this).addClass('active');
    const tabType = $(this).data('type');
    $('.sd__tab-container').removeClass('visible');
    $(`.sd__tab-container[data-type="${tabType}"]`).addClass('visible');
  });
}

$(document).ready(function() {
  initSearchDropTabs();
});

$('.nav-item.drop-nav').on('click', function() {
  $(this).toggleClass('visible');
});

$('.add-fav').on('click', function() {
  $(this).toggleClass('check');
});

$('#mobile-nav').on('click', function() {
  $('body').toggleClass('viewNav');
});

$('.nav-item.drop-nav').on('click', function() {
  $('.sub-nav-list').toggleClass('visible');
});

function handleSearchBarPosition() {
  const $searchBar = $('.search__bar');
  const $navigation = $('.navigation');
  const originalParent = $searchBar.parent();
  function checkScreenSize() {
    if ($(window).width() <= 960) {
      if (!$searchBar.parent().is($navigation)) {
        $searchBar.prependTo($navigation);
      }
    } else {
      if (!$searchBar.parent().is(originalParent)) {
        $searchBar.appendTo(originalParent);
      }
    }
  }
  checkScreenSize();
  $(window).on('resize', checkScreenSize);
}

$(document).ready(function() {
  handleSearchBarPosition();
});