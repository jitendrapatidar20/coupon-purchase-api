<!DOCTYPE html>
<html lang="en" class="h-100">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="robots" content="index, follow" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="format-detection" content="telephone=no">
    <!-- PAGE TITLE HERE -->
    <title>Login | <?= APP_NAME ?> B2B</title>

    <!-- FAVICONS ICON -->
    <link rel="shortcut icon" type="image/png" href="<?= base_url() ?>/assets/images/favicon.png" />
    <link href="<?= base_url() ?>/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/sweetalert/sweetalert2.min.css">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/vendor/toastr/css/toastr.min.css">
</head>

<body class="vh-100" data-primary="<?=COLOR_THEME?>">
    <div class="authincation h-100">
        <div class="container h-100">
            <div class="row justify-content-center h-100 align-items-center">
                <div class="col-md-6">
                    <div class="authincation-content">
                        <div class="row no-gutters">
                            <div class="col-xl-12">
                                <div class="auth-form">
                                    <div class="text-center mb-3">
                                        <a>
                                            <img class="logo-abbr" src="<?= base_url('assets/images/') ?>icon.png" />
                                            <img class="brand-title" src="<?= base_url('assets/images/') ?>logo.png" />
                                        </a>
                                    </div>
                                    <h4 class="text-center mb-4">Sign in your account</h4>
                                    <form action="" id="login_form" name="login_form">
                                        <?= csrf_field(); ?>
                                        <div class="mb-3">
                                            <label class="mb-1"><strong>Username</strong></label>
                                            <input type="text" class="form-control" name="username" id="username" placeholder="Username">
                                        </div>
                                        <div class="mb-3">
                                            <label class="mb-1"><strong>Password</strong></label>
                                            <input type="password" class="form-control" name="password" id="password" placeholder="Password">
                                        </div>
                                        <div class="row d-flex justify-content-between mt-4 mb-2">
                                            <!-- <div class="mb-3">
                                                <div class="form-check custom-checkbox ms-1">
                                                    <input type="checkbox" class="form-check-input" id="basic_checkbox_1">
                                                    <label class="form-check-label" for="basic_checkbox_1">Remember my preference</label>
                                                </div>
                                            </div> -->
                                            <!-- <div class="mb-3">
                                                <a href="page-forgot-password.html">Forgot Password?</a>
                                            </div> -->
                                        </div>
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-primary btn-block submit-btn">Sign Me In</button>
                                        </div>
                                    </form>
                                    <div class="new-account mt-3">
                                        <!-- <p>Don't have an account? <a class="text-primary" href="page-register.html">Sign up</a></p> -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!--**********************************
        Scripts
    ***********************************-->

    <!-- Required vendors -->
    <script src="<?= base_url() ?>/assets/js/jquery.min.js"></script>
    <script src="<?= base_url() ?>/assets/js/jquery.validate.min.js"></script>
    <!-- <script src="<?= base_url() ?>/assets/vendor/global/global.min.js"></script> -->
    <script src="<?= base_url() ?>/assets/js/custom.min.js"></script>
    <script src="<?= base_url() ?>/assets/js/dlabnav-init.js"></script>
    <script src="<?= base_url() ?>/assets/js/styleSwitcher.js"></script>
    <script src="<?= base_url() ?>/assets/vendor/toastr/js/toastr.min.js"></script>

    <script src="<?= base_url() ?>/assets/sweetalert/sweetalert2.min.js"></script>
    <script>
        function toastrSuccess(msg) {
            toastr.success(msg, "Success.", {
                timeOut: 500000000,
                closeButton: !0,
                debug: !1,
                newestOnTop: !0,
                progressBar: !0,
                positionClass: "toast-top-right",
                preventDuplicates: !0,
                onclick: null,
                showDuration: "300",
                hideDuration: "1000",
                extendedTimeOut: "1000",
                showEasing: "swing",
                hideEasing: "linear",
                showMethod: "fadeIn",
                hideMethod: "fadeOut",
                tapToDismiss: !1,
            });
        }

        function toastrWarning(msg) {
            toastr.warning(msg, "Warning!", {
                positionClass: "toast-top-right",
                timeOut: 5e3,
                closeButton: !0,
                debug: !1,
                newestOnTop: !0,
                progressBar: !0,
                preventDuplicates: !0,
                onclick: null,
                showDuration: "300",
                hideDuration: "1000",
                extendedTimeOut: "1000",
                showEasing: "swing",
                hideEasing: "linear",
                showMethod: "fadeIn",
                hideMethod: "fadeOut",
                tapToDismiss: !1,
            });
        }

        function toastrError(msg) {
            toastr.error(msg, "Error!", {
                positionClass: "toast-top-right",
                timeOut: 5e3,
                closeButton: !0,
                debug: !1,
                newestOnTop: !0,
                progressBar: !0,
                preventDuplicates: !0,
                onclick: null,
                showDuration: "300",
                hideDuration: "1000",
                extendedTimeOut: "1000",
                showEasing: "swing",
                hideEasing: "linear",
                showMethod: "fadeIn",
                hideMethod: "fadeOut",
                tapToDismiss: !1,
            });
        }
        $("form[name='login_form']").validate({
            errorElement: 'div',
            rules: {
                username: "required",
                password: "required",
            },
            submitHandler: function(form, event) {
                $(".submit-btn").attr("disabled", true);
                $("#preloader").show();
                var formData = new FormData($('#login_form')[0]);
                getCurrentLocation()
                    .then(function(coordinates) {
                        formData.append("latitude", coordinates.latitude);
                        formData.append("longitude", coordinates.longitude);
                        $.ajax({
                            url: "<?= base_url('login/adminAction') ?>",
                            type: 'POST',
                            mimeType: "multipart/form-data",
                            contentType: false,
                            cache: false,
                            processData: false,
                            dataType: 'json',
                            data: formData,
                            success: function(data) {
                                $("#preloader").hide();
                                if (data.status == true) {
                                    window.location.href = data.redUrl;
                                } else {
                                    $(".submit-btn").attr("disabled", false);
                                    if (data.validationError) {
                                        var err = "";
                                        $.each(data.validationError, function(propName, propVal) {
                                            err += propVal;
                                        });
                                        toastrError(err);
                                    } else {
                                        toastrError(data.msg);
                                    }
                                }
                            }
                        });
                    })
                    .catch(function(error) {
                        $(".submit-btn").attr("disabled", false);
                        toastrError("Unable to get location!");
                    });
            }
        });

        function getCurrentLocation() {
            return new Promise(function(resolve, reject) {
                // Success callback function to handle the retrieved coordinates
                function successCallback(position) {
                    var obj = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };

                    // Resolve the Promise with the obj
                    resolve(obj);
                }
                // Error callback function
                function errorCallback(error) {
                    // Reject the Promise with the error message
                    reject(error);
                }
                // Get the user's current location
                navigator.geolocation.getCurrentPosition(successCallback, errorCallback);
            });
        }
    </script>
</body>


</html>