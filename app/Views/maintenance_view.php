<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>TerritoryServant - Ylläpito</title>
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/navbar.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/territory_update.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/territoryServant.css') ?>">
  
  <script src="<?= base_url('assets/javascript/territoriesToPDF.js') ?>"></script>
  
  <!--link jquery ui css-->
  <link type="text/css" rel="stylesheet" href="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.css') ?>" />

  <!--load jquery-->
  <script src="<?= base_url('assets/javascript/jquery-1.10.2.js') ?>"></script>
  <!--load jquery ui js file-->
  <script src="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.js') ?>"></script>
  
  <script src="<?= base_url('assets/javascript/table_filter.js') ?>"></script>  

</head>

<body>

  <div class="wrapper">
    <!-- Asetetaan navigointipalkki ja tämä sivu aktiiviseksi -->
    <?php
    $sivu_tunnus = "4";
    $yllapito_nakyma = "maintenance";
    session()->set('sivutunnus', $sivu_tunnus);
    ?>
    <?= view('common/navbar', ['yllapito_nakyma' => $yllapito_nakyma]) ?>

    <div class="headerArea">
      <!-- Asetetaan sivun pääotsikko -->
      <h1>TerritoryServant - Alueiden ylläpito</h1>
    </div>

    <div class="filterArea">
      <div class="selectortable">
          <!-- Etsi / Rajaa -->
          <div class="selector-column selector-filter">
              <label for="filterString">Etsi / Rajaa</label>

              <input type="search"
                    id="filterString"
                    data-singular="alue"
                    data-plural="aluetta"
                    placeholder="Filter"
                    value="<?= esc($filter) ?>">

              <?php
              $display_baseurl = base_url("maintenance")
                  . "?sort_by=" . $sort_by
                  . "&sort_order=" . $sort_order;
              ?>

              <input type="hidden" id="displayBaseUrl"
                    value="<?= $display_baseurl ?>">

              <input type="hidden" id="base_status_url"
                    value="<?= base_url("update_status") ?>">
              <input type="hidden" id="base_delete_url"
                    value="<?= base_url("delete") ?>">
          </div>

          <!-- Koodi valinta -->
          <div class="selector-column selector-code">
              <label for="terrCodeChkBoxChooser">Koodi</label>

              <input type="hidden" id="selCodeOld"
                    value="<?= $code_sel ?>">

              <select id="terrCodeChkBoxChooser"
                      onchange="onTerritoryCodeChange()">
                  <option value="0" <?= $code_sel == "0" ? 'selected' : '' ?>>
                      Kaikki
                  </option>

                  <?php foreach ($territory_codes as $territory_code): ?>
                      <?php foreach ($territory_code as $key => $value): ?>
                          <option value="<?= $value ?>"
                              <?= $code_sel == $value ? 'selected' : '' ?>>
                              <?= $value ?>
                          </option>
                      <?php endforeach; ?>
                  <?php endforeach; ?>
              </select>
          </div>

          <!-- Perustilaan -->
          <div class="selector-column selector-reset">
              <label>Perustilaan</label>
              <input type="button"
               value="CLR"
               class="clearButton"
               onclick="clearAndReset()" />
          </div>          
      </div> <!-- selectortable -->

    </div> <!-- filterArea -->

    <div id="content">
      <?php 
        $form_open_parameter = "check_update";

        $form_open_parameter .= "/" . ($code_sel ?: '0');
        $form_open_parameter .= "/" . ($filter !== '' ? urlencode($filter) : '0');

        $attributes = ['class' => 'maintenance_form'];

        echo form_open($form_open_parameter,$attributes);
      ?>
      
      <div class="form-content-area ">
        <div class="table-container">
          <table id="table2" class="table">
            <thead>
                <tr>
                  <?php foreach ($display_fields as $field_name => $field_display): ?>
                    <?php
                      $new_order = (
                          $sort_order == 'asc' && $sort_by == $field_name
                      ) ? 'desc' : 'asc';

                      $hdrurl = base_url('maintenance')
                          . '?sort_by=' . $field_name
                          . '&sort_order=' . $new_order
                          . '&code=' . urlencode($code_sel);

                      if ($filter !== '') {
                        $hdrurl .= '&filter=' . urlencode($filter);
                      }
                    ?>
                    <th class="<?= $sort_by == $field_name ? 'sort_' . $sort_order : '' ?>">
                      <a href="#"
                        onclick="sortBy('<?= $field_name ?>', '<?= $new_order ?>'); return false;">
                        <?= esc($field_display) ?>
                      </a>
                    </th>
                  <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php $rowidx = 0; ?>
                <?php foreach ($alueet as $alue) { ?>
                    <tr class="<?php echo empty($alue->$field_name) ? 'two-row-delete' : ''; ?>">
                        <?php $rowidx++; ?>
                        <?php foreach ($display_fields as $field_name => $field_display) {
                            $field_id_data = $field_name . $rowidx;
                            $field_name_data = $field_name . "[]";
                            $field_name_old_data = $field_name . "_old" . "[]";
                            
                            $field_input_name_id = "input_". $field_name . $rowidx;
                            $field_input_name_old_id = "input_old_". $field_name . $rowidx;
                            $field_name_old = $field_name . "_old";
                            
                            switch ($field_name) {
                                case "alue_code": ?>
                                    <td id="<?php echo $field_id_data; ?>"> 
                                      <?php 
                                      $attributes = [
                                          'class' => $field_name
                                      ];
                                      echo form_label($alue->$field_name, $field_id_data, $attributes);
                                      $data_hidden = [
                                              'type'  => 'hidden',
                                              'id'    => $field_input_name_old_id,
                                              'name'  => $field_name_old_data,
                                              'value' =>  $alue->$field_name,
                                              'class' => $field_name_old
                                          ];
                                      echo form_input($data_hidden);
                                      ?> 
                                    </td>
                                    <?php
                                    break;

                                case "event_count": ?>
                                    <td id="<?php echo $field_id_data; ?>"> 
                                      <div class="delete_link_container">
                                      <?php
                                      if ($alue->alue_group == '99') {
                                        // Palauta
                                        $recover_url = base_url('update_status')
                                            . '?terr=' . urlencode($alue->alue_code)
                                            . '&action=recover';

                                        if ($filter !== '') {
                                            $recover_url .= '&filter=' . urlencode($filter);
                                        }
                                        
                                        ?>
                                        <a class="delete-link-row"
                                          id="<?php echo "recover_" . $alue->alue_code; ?>"
                                          href="<?php echo $recover_url; ?>"
                                          onclick="addFilterToUrl(this);">
                                            Palauta
                                        </a>                                        
                                      <?php
                                      } else {
                                        // Poista
                                        $delete_url = base_url('update_status')
                                            . '?terr=' . urlencode($alue->alue_code)
                                            . '&action=delete';

                                        if ($filter !== '') {
                                            $delete_url .= '&filter=' . urlencode($filter);
                                        }
                                        ?>
                                        <a class="delete-link-row"
                                          id="<?php echo "delete_" . $alue->alue_code; ?>"
                                          href="<?php echo $delete_url; ?>"
                                          onclick="addFilterToUrl(this);">
                                            Merkitse poistetuksi
                                        </a>                                        
                                        <?php
                                          if (empty($alue->$field_name)) {
                                            $delete_url = base_url('delete_territory')
                                              . '?terr=' . urlencode($alue->alue_code);

                                            if ($filter !== '') {
                                                $delete_url .= '&filter=' . urlencode($filter);
                                            }
                                          ?>
                                            <a href="#" class="delete-link-row" onclick="confirmDelete('<?php echo $alue->alue_code; ?>', '<?php echo $delete_url; ?>'); return false;">
                                              Poista pysyvästi
                                            </a>
                                          <?php } ?>
                                        <?php } ?>
                                      </div>
                                    </td>
                                    <?php
                                    break;
  
                                default: ?>
                                    <td id="<?php echo $field_id_data; ?>">
                                      <?php 
                                      //Editoitava kenttä
                                      $data = [
                                          'type'  => 'text',
                                          'id'    => $field_input_name_id,
                                          'name'  => $field_name_data,
                                          'value' =>  $alue->$field_name,
                                          'class' => $field_name
                                      ];
                                      echo form_input($data);
                          
                                      //Piilokenttä vanhaa arvoa varten
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' =>  $alue->$field_name,
                                          'class' => $field_name_old
                                      ];
                                      echo form_input($data_hidden);
                                      ?> 
                                    </td>
                                    <?php
                                    break;
                            } // switch
                        } //foreach display_fields ?>
                    </tr>
                <?php } //foreach alueet ?>
            </tbody>
          </table>
        </div><!-- table-container -->
        <div>
          <input type="hidden" name="filter" id="filter_param" value="<?= esc($filter) ?>">

          <?php
          $data_hidden = [
              'type'  => 'hidden',
              'id'    => 'submit_action',
              'name'  => 'action',
              'value' => 'Update',
              'class' => 'submit_action_btn'
          ];
          echo form_input($data_hidden);
          ?>
        </div>

        <div class="form-button-area">
          <div class="form-info-area">
            <div class="form-error">
              <?= session()->getFlashdata('error') ?>
            </div>
            <div class="form-info">
              <?= session()->getFlashdata('info') ?>
            </div>
            <div class="form-success">
              <?= session()->getFlashdata('success') ?>
            </div>
          </div><!-- form-info-area -->           

          <div class="form-button-group">
            <div class="button-left">
             <?php
             $data = [
                 'type'  => 'submit',
                 'id'    => 'submit_update',
                 'name'  => 'action_btn',
                 'value' => 'Päivitä',
                 'class' => 'submit_btn'
             ];
               
             $js = ['onClick' => 'jsFunction_update(this);'];
             echo form_input($data,' ',$js);
             ?>
            </div>
 
            <div class="form-buttons-center">
              <?php if ($can_undo) {
                $data = [
                    'type'  => 'image',
                    'id'    => 'submit_undo',
                    'name'  => 'action_btn',
                    'value' => 'Undo',
                    'class' => 'submit_undo',
                    'src' => base_url("assets/images/Undo.jpg"),
                    'title' => 'Kumoa'
                ];
                
                $js = ['onClick' => 'jsFunction_undo(this);'];
                echo form_submit($data,' ',$js);
              } else {
                $data = [
                    'type'  => 'image',
                    'id'    => 'submit_undo_disabled',
                    'name'  => 'action_btn_disabled',
                    'value' => 'Undo',
                    'class' => 'submit_btn_disabled',
                    'src' => base_url("assets/images/Undo_disabled.jpg"),
                    'disabled'  => 'true'
                ];
                echo form_submit($data);
              } ?>

              <?php if ($can_redo) {
                $data = [
                    'type'  => 'image',
                    'id'    => 'submit_redo',
                    'name'  => 'action_btn',
                    'value' => 'Redo',
                    'class' => 'submit_undo',
                    'src' => base_url("assets/images/Redo.jpg"),
                    'title' => 'Tee uudelleen'
                ];
                
                $js = ['onClick' => 'jsFunction_redo(this);'];
                echo form_submit($data,' ',$js);
                
              } else {
                $data = [
                    'type'  => 'image',
                    'id'    => 'submit_redo_disabled',
                    'name'  => 'action_btn_disabled',
                    'value' => 'Redo',
                    'class' => 'submit_btn_disabled',
                    'src' => base_url("assets/images/Redo_disabled.jpg"),
                    'disabled'  => 'true'
                ];
                echo form_submit($data);
              } ?>
            </div>

            <div class="button-right">
                <?php
                $data = [
                  'type'  => 'submit',
                  'id'    => 'submit_add',
                  'name'  => 'action_btn',
                  'value' => 'Lisää',
                  'class' => 'submit_btn'
                ];
                
                $js = ['onClick' => 'jsFunction_add(this);'];
                echo form_input($data,' ',$js);
                ?>
            </div>
          </div><!-- form-button-group -->
        </div><!-- form-button-area -->
      </div ><!-- form-content-area -->
    
    <?php echo form_close(); ?>

    </div><!-- content -->

    <div class="bottomArea">
      <div class="totalcount">
        <span>
          Löytyi:
          <span id="tableRowCount"><?= $num_results ?></span>
          <span id="tableRowUnit"><?= $num_results == 1 ? 'alue' : 'aluetta' ?></span>.
        </span>
      </div>
      <div class="bottomButtons">
        <input type="button"
               value="Raportti"
               class="btnAction"
               onclick="territoryMaintenanceToPDF()" />
      
      </div>
    </div><!-- bottomArea -->

  </div><!-- wrapper -->
  
  <div id="confirmModal" class="confirm-dialog">
    <div class="confirm-dialog-container">
        
      <div class="confirm-text" id="confirmLine1"></div>
  		<div class="confirm-text" id="confirmLine2"></div>
        
      <div class="confirm-button-area">
        <div class="confirm-button-group">
          <button class="confirm-button-left" id="confirmYes">Kyllä</button>
          <button class="confirm-button-right" onclick="closeConfirm()">Ei</button>
        </div>
      </div>

    </div><!-- confirm-dialog-container -->
  </div><!-- confirm-dialog -->
  
</body>

<script>

function jsFunction_update(me) {
	document.getElementById("submit_action").value = "Update";
}

function jsFunction_add(me) {
	document.getElementById("submit_action").value = "Add";
}

function jsFunction_undo(me) {
	document.getElementById("submit_action").value = "Undo";
}

function jsFunction_redo(me) {
	document.getElementById("submit_action").value = "Redo";
}

function confirmDelete(areaCode, deleteUrl) {
	document.getElementById('confirmLine1').innerHTML =
	    'Olet poistamassa aluetta <span class="bold-area">' + areaCode + '</span>.';

    document.getElementById('confirmLine2').textContent =
        'Haluatko jatkaa?';

    document.getElementById('confirmYes').onclick = function() {
        window.location.href = deleteUrl;  // Varsinainen poistokutsu
    };

    document.getElementById('confirmModal').style.display = 'block';
}

function closeConfirm() {
    document.getElementById('confirmModal').style.display = 'none';
}

function buildUrl() {
    const code = document.getElementById("terrCodeChkBoxChooser").value;
    const filter = document.getElementById("filterString").value;

    const base = document.getElementById("displayBaseUrl").value;

    const url = new URL(base, window.location.origin);

    url.searchParams.set("code", code);

    if (filter) {
        url.searchParams.set("filter", filter);
    } else {
        url.searchParams.delete("filter");
    }

    return url.toString();
}

function addFilterToUrl(link) {
    const filter = document.getElementById('filter_param').value;
    const url = new URL(link.href);

    url.searchParams.set('filter', filter);
    link.href = url.toString();
}

function onTerritoryCodeChange() {
    window.location.href = buildUrl();
}

function clearAndReset() {
    document.getElementById('filterString').value = '';
    // Ohjataan perustilaan
    window.location.href = "<?php echo base_url('maintenance'); ?>";
}

function sortBy(field, currentOrder) {

    const url = new URL(buildUrl(), window.location.origin);

    url.searchParams.set("sort_by", field);
    url.searchParams.set("sort_order", currentOrder);

    window.location.href = url.toString();

    return false;
}


</script>
</html>
