$(document).ready(function() {
    $('form').submit(function(e) {
        // Предотвращаем отправку формы, чтобы выполнить свою логику
        e.preventDefault();

        // Здесь определяем submitButton и submitButtonValue
        var submitButton = $(this).find('button[type="submit"]');
        var submitButtonValue = submitButton.html();

        // Получаем значения атрибутов action, method и captcha
        var actionValue = $(this).attr('action-url');
        var methodValue = $(this).attr('http-method');
        var captchaValue = $(this).attr('captcha');

        var refresh = $(this).attr('refresh');

        var modal = $(this).attr('modal');

        // Get the value of the submit button to restore it later
        // var submitButton = $('button[type="submit"]', this);

        // if(submitButton.length == 0){
        //     var submitButton = $('button[type="button"]', this);
        //}


        if(captchaValue == "true"){
            var captchaGetResponse = grecaptcha.getResponse();
            if (captchaGetResponse === "") {
                $("#googleCaptchaV2__form_submit").data('form', this);
                $("#googleCaptchaV2").modal('show');
                return;
            }
        }

        const swalWithBootstrapButtons = Swal.mixin({
            buttonsStyling: false,
            confirmButtonText: 'Ok'
        });        

        var form = $(this);

        var form_data = new FormData(this); // Собираем все данные из формы

        var data = $.ajax(actionValue, {
            method: methodValue,
            xhrFields: {
                withCredentials: true,
            },
            crossDomain: true,
            global: true,
            data: form_data,
            processData: false,
            contentType: false,
            beforeSend: function (data) {
                // $('button[type="submit"]', this).html(`
                //     <div class="spinner-border text-light spinner-small" role="status">
                //         <span class="sr-only">Отправка...</span>
                //     </div>
                // `);
            },
            complete: function () {
                // Restore the original submit button value
                //submitButton.html(submitButtonValue);
                if(captchaValue == "true"){
                    grecaptcha.reset();
                }
            },
            always: function () {
                // Восстанавливаем исходное значение кнопки отправки
                //submitButton.html(submitButtonValue);
                if(captchaValue == "true"){
                    grecaptcha.reset();
                }
            },
            success: function (data) {
                //submitButton.html(submitButtonValue);
                if (data["status"] == "success") {
                    msg = `
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <span class="alert-inner--icon"><i class="fa-solid fa-circle-check"></i></span>
                            <span class="alert-inner--text">`+data["msg"]+`</span>
                        </div>
                    `;
                    if(data["closemodal"] !== undefined){
                        $("#"+data["closemodal"]).modal("hide");
                    }
                    if(data["statusmodal"] !== undefined){
                        swalWithBootstrapButtons.fire({
                            icon: 'success',
                            title: 'Success',
                            html: "<b>" + data["msg"] + "</b>",
                            showConfirmButton: true,
                            showCloseButton: true,
                            timer: 0
                        }).then((result) => {
                            if (result.isConfirmed) {
                                clearGetParams();
                            }
                        });
                    }
                    if(modal == "true"){
                        if(data["modal"] == undefined){
                            swalWithBootstrapButtons.fire({
                                icon: 'success',
                                title: 'Success',
                                html: "<b>" + data["msg"] + "</b>",
                                showConfirmButton: true,
                                showCloseButton: true,
                                timer: 0
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    clearGetParams();
                                }
                            });
                        }else{
                            $(".status-box").html("");
                            $("#otp_type").val(data["otp_type"]);
                            $("#otp_amount").val(data["otp_amount"]);
                            $("#otp_wallet").val(data["otp_wallet"]);
                            $("#otp_payment_system").val(data["otp_payment_system"]);
                            $("#otp_code").val("");
                            $("#"+data["modal"]).modal("show");
                        }
                    }else if(modal == "alertify"){
                        alertify.success(''+data["msg"]+'');
                    }
                }
                if(data["redirect"] !== undefined){
                    if(data["timeout"] !== undefined){
                        setTimeout(function() {
                            window.location.href = data["redirect"];
                        }, data["timeout"]);
                    }
                    if(data["timeout"] == undefined){
                        window.location.href = data["redirect"];
                    }
                }
                if(data["copy"] !== undefined){
                    navigator.clipboard.writeText(data["copy"]).then(function() {
                        console.log('Text copied');
                    }, function(err) {
                        alert('Copy error');
                    });
                }
                if(data["status"] == "err"){
                    msg = `
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <span class="alert-inner--icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                            <span class="alert-inner--text">`+data["msg"]+`</span>
                        </div>
                    `;
                    if(modal == "true"){
                        swalWithBootstrapButtons.fire({
                            icon: 'error',
                            title: 'Error',
                            html: "<b>" + data["msg"] + "</b>",
                            showCloseButton: true,
                        }).then((result) => {
                            if(refresh == "true"){
                                if (result.isConfirmed) {
                                    clearGetParams();
                                }
                            }
                        });
                    }else if(modal == "alertify"){
                        alertify.error(''+data["msg"]+'');
                    }
                }
                if(modal !== "true"){
                    if(data["status"] == "err"){
                        $(form).find('div[class="status-box"]').html(msg);
                    }else{
                        $(form).find('div[class="status-box"]').html(msg);
                    }
                }

                if (captchaValue == "true" || captchaValue == "dedicated") {
                    grecaptcha.reset();
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                //submitButton.html(submitButtonValue);
                var errorMsg = `
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <span class="alert-inner--icon"><i class="fas fa-fire"></i></span>
                        <span class="alert-inner--text">An error occurred while executing the request. try again</span>
                    </div>
                `;

                if(modal == "true"){
                    swalWithBootstrapButtons.fire({
                        icon: 'error',
                        title: 'Error',
                        text: "An error occurred while executing the request. try again",
                        showCloseButton: true,
                    }).then((result) => {
                        if(refresh == "true"){
                            if (result.isConfirmed) {
                                clearGetParams();
                            }
                        }
                    });
                }

                if(modal !== "true"){
                    $(form).find('div[class="status-box"]').html(errorMsg);
                }

                // Reset reCAPTCHA regardless of the form submission status
                if (captchaValue == "true" || captchaValue == "dedicated") {
                    grecaptcha.reset();
                }
            }            
        }).responseText;

    });
});

function onGoogleCaptchaV2Success(response) {
    var form = $("#googleCaptchaV2__form_submit").data('form');
    $(form).find('input[class="g-recaptcha-response"]').val(response);
    setTimeout(function() {
        $("#googleCaptchaV2").fadeOut(function() {
            $(this).modal('hide');
        });
        setTimeout(function() {$(form).submit();}, 500);
    }, 1000);
}

function onGoogleCaptchaV2Expired() {
    grecaptcha.reset();
}