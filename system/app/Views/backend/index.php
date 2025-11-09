<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!--PAGE TITLE HERE -->
    <title><?= $pageTitle ?? 'Default' ?></title>

    <!-- FAVICONS ICON -->
    <link rel="shortcut icon" type="image/png" href="<?= base_url() ?>/assets/images/favicon.png" />

    <link href="<?= base_url() ?>/assets/vendor/jquery-nice-select/css/nice-select.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/vendor/nouislider/nouislider.min.css">
    <!-- Style css -->
    <link href="<?= base_url() ?>/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/vendor/toastr/css/toastr.min.css">
    <link href="<?= base_url() ?>/assets/vendor/datatables/css/jquery.dataTables.min.css" rel="stylesheet">
    <script src="<?= base_url() ?>/assets/vendor/global/global.min.js"></script>
    <script src="<?= base_url() ?>/assets/vendor/datatables/js/jquery.dataTables.min.js"></script>
</head>

<body data-layout="vertical" data-header-position="static" data-sidebar-position="static" data-sidebar-style="full" data-typography="cairo" data-primary="<?= COLOR_THEME ?>">

    <div id="main-wrapper" class="show">
        <?= $this->include('backend/common/header') ?>
        <?= $this->include($pagename); ?>
        <?= $this->include('backend/common/footer') ?>
    </div>

    <!--**********************************
        Scripts
    ***********************************-->
    <!-- Required vendors -->
    <script src="<?= base_url() ?>/assets/vendor/lightgallery/js/lightgallery-all.min.js"></script>
    <script src="<?= base_url() ?>/assets/vendor/jquery-nice-select/js/jquery.nice-select.min.js"></script>
    <script src="<?= base_url() ?>/assets/vendor/toastr/js/toastr.min.js"></script>
    <script src="<?= base_url() ?>/assets/js/custom.min.js"></script>
    <script src="<?= base_url() ?>/assets/js/dlabnav-init.js"></script>
    <script src="<?= base_url() ?>/assets/js/demo.js"></script>
    <!-- <script src="<?= base_url() ?>/assets/js/styleSwitcher.js"></script>     -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.6.15/dist/sweetalert2.all.min.js"></script>

    <!-- daterangepicker -->
    <link href="<?= base_url() ?>/assets/vendor/bootstrap-daterangepicker/daterangepicker.css" rel="stylesheet">
    <script src="<?= base_url() ?>/assets/vendor/moment/moment.min.js"></script>
    <script src="<?= base_url() ?>/assets/vendor/bootstrap-daterangepicker/daterangepicker.js"></script>
    <script src="<?= base_url() ?>/assets/js/plugins-init/bs-daterange-picker-init.js"></script>
    <!-- end daterangepicker -->
    <script>
        $('.data_export_btn').attr('disabled', true)
        var currentDate = new Date();
        var firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
        var sevenDaysLater = new Date(firstDay);
        var lastDay = new Date(sevenDaysLater.setDate(firstDay.getDate() + 7));
        // var lastDay = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0);
        $('.input-daterange-datepicker').daterangepicker({
            startDate: firstDay,
            endDate: lastDay,
            locale: {
                format: 'YYYY-MM-DD', // Set your desired date format
            },
            maxSpan: {
                days: 7
            },
            // ranges: {
            //     'Current Month': [firstDay, lastDay],
            //     'Last 7 Days': [moment().subtract(6, 'days'), moment()],
            //     'Last 30 Days': [moment().subtract(29, 'days'), moment()],
            //     'This Month': [moment().startOf('month'), moment().endOf('month')],
            //     'Next Month': [moment().add(1, 'month').startOf('month'), moment().add(1, 'month').endOf('month')]
            // },
            buttonClasses: ['btn', 'btn-sm'],
            applyClass: 'btn-danger',
            cancelClass: 'btn-inverse'
        });
        $(document).on('change', '.input-daterange-datepicker', function() {
            $('.data_export_btn').prop('disabled', false);
        });

        $('.ClearFilterData').on('click', function() {
            $('.data_export_btn').prop('disabled', true);
        });
        $('.input-daterange-datepicker').val(null)
    </script>
</body>


</html>