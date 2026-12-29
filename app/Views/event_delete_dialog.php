<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>TerritoryServant - Tapahtumat</title>
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/terr_mark.css') ?>">

  <!--link jquery ui css-->
  <link type="text/css" rel="stylesheet" href="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.css') ?>">

  <!--load jquery-->
  <script src="<?= base_url('assets/javascript/jquery-1.10.2.js') ?>"></script>
  <!--load jquery ui js file-->
  <script src="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.js') ?>"></script>

</head>

<body>

  <div class="container">
    <?= form_open('eventView/check_delete_options', [
      'class' => 'dialog_form_area delete_event_area'
    ]) ?>
      
      <div class="dialog-form-container">

        <!-- Header -->
        <div class="dialog-form-header">
          <h1>Tapahtumien poisto</h1>
        </div>
    
        <div class="delete_event_subhdr">
          Poista vanhat tapahtumamerkinnät
        </div>
    
        <!-- Sisältö -->
        <div class="dialog-form-content">
          <div class="delete_settings">
            <div class="delete_setting">
              Poista tapahtumamerkinnät, jotka on tehty
              <?php 
                echo form_dropdown(
                  'archive_years',            // name-attribuutti
                  $archiveYearsOptions,       // vaihtoehdot
                  $selectedYear,              // oletusvalinta
                ['class' => 'year_dropdown'] // HTML-luokka (valinnainen)
                ); 
              ?>
              sitten.
            </div>

            <div class="delete_setting">
              Poista myös henkilöt, joilla ei ole merkittyjä alueita:
              <?php 
                echo form_checkbox([
                  'name'    => 'delete_persons',
                  'id'      => 'delete_persons',
                  'value'   => '1',
                  'checked' => ($deletePersons == 1),
                  'class'   => 'delete_checkbox'
                ]); 
              ?>
            </div>
          </div>

          <?php if (isset($deleted_event_count)) : ?>
            <div class="delete_feedback">
              <p>Poistettiin <?php echo $deleted_event_count; ?> tapahtumaa.</p>

              <?php if (!empty($deletePersons)) : ?>
                <p>Poistettiin <?php echo $deleted_person_count; ?> henkilöä, joilla ei ole ollut alueita.</p>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div><!-- dialog-form-content -->

        <div class="footer-area">
          <!-- Virheilmoitus -->
          <div class="form-error">
              <?= session()->getFlashdata('error') ?>
          </div>

          <?php
            $has_error = session()->get('validation_error') === true;
          ?>

          <!-- Painikkeet -->
          <div class="button-group">
            <div class="button-left">
              <?php echo form_submit([
                'class' => 'submit_btn',
                'name'  => 'action',
                'value' => 'Poista'
              ]); ?>
            </div>
    
            <div class="button-right">
              <?php echo form_submit([
                'class' => 'submit_btn',
                'name'  => 'action',
                'value' => 'Paluu'
              ]); ?>
            </div>
          </div><!-- button-group -->
        </div><!-- footer-area -->

    </div><!-- dialog-form-container -->
    <?php echo form_close(); ?>
  
  </div><!-- container -->
</body>
</html>