<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>TerritoryServant - Ylläpito</title>
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/navbar.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/person.css') ?>">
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
    <?php $sivu_tunnus = "4"; ?>
    <?php session()->set('sivutunnus', $sivu_tunnus); ?>
    <?= view('common/navbar') ?>

    <div class="headerArea">
      <!-- Asetetaan sivun pääotsikko -->
      <h1>TerritoryServant - Henkilötietojen ylläpito</h1>
    </div>

    <div class="filterArea">
      <div class="selectortable">
          <!-- Etsi / Rajaa -->
          <div class="selector-column selector-filter">
              <label for="filterString">Etsi / Rajaa</label>

              <input type="search"
                     id="filterString"
                     data-singular="henkilö"
                     data-plural="henkilöä"
                     placeholder="Filter"
                     value="<?= esc($filter) ?>">

              <?php
              $display_baseurl = base_url("persons")
                  . "?sort_by=" . $sort_by
                  . "&sort_order=" . $sort_order;
              ?>

      		    <input type="hidden" id="displayBaseUrl" 
                    value="<?php echo $display_baseurl; ?>" />

              <input type="hidden" id="base_update_url" 
                    value="<?php echo base_url("index.php/Person_controller/update"); ?>" />

              <input type="hidden" id="base_delete_url" 
                    value="<?php echo base_url("index.php/Person_controller/delete"); ?>" />
          </div>

          <!-- Ryhmä -->
          <div class="selector-column selector-group">
              <label for="groupCodeChkBoxChooser">Ryhmäkoodi</label>

              <input type="hidden" id="selCodeOld"
                    value="<?= $group_limit_sel ?>">

              <select id="groupCodeChkBoxChooser"
                      onchange="onGroupCodeChange()">
		        	  <?php foreach ($group_limit_codes as $key=>$value) { ?>
                  <option value="<?php echo $value; ?>" <?php if ($group_limit_sel == $value) echo "selected=\"selected\""?> >
                    <?php echo $key; ?>
                  </option>
                  <?php }
                ?>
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
        $attributes = [
            'id' => 'person_update_form',
            'class' => 'maintenance_form'
        ];

        echo form_open('check_person_update', $attributes);
      ?>

      <div class="form-content-area">
        <div class="table-container">
          <table id="table2" class="table">
            <thead>
                <tr>
                  <?php foreach ($display_fields as $field_name => $field_display): ?>
                    <?php
                      $new_order = (
                          $sort_order == 'asc' && $sort_by == $field_name
                      ) ? 'desc' : 'asc';

                      $hdrurl = base_url('persons')
                          . '?sort_by=' . $field_name
                          . '&sort_order=' . $new_order
                          . '&group_limit_sel=' . urlencode($group_limit_sel);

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
                <?php $rowidx = 0; $personid = 0; ?>
                <?php foreach ($persons as $person) { ?>
                    <tr>
                        <?php $rowidx++; ?>
                        <?php foreach ($display_fields as $field_name => $field_display) {
                            $field_id_data = $field_name . $rowidx;
                            $field_name_data = $field_name . "[]";
                            $field_name_old_data = $field_name . "_old" . "[]";
                            
                            $field_input_name_id = "input_". $field_name . $rowidx;
                            $field_input_name_old_id = "input_old_". $field_name . $rowidx;
                            $field_name_old = $field_name . "_old";
                            
                            switch ($field_name) {
                                case "person_id": ?>
                                    <td id="<?php echo $field_id_data; ?>">
                                      <?php
                                      $attributes = [
                                      'class' => $field_name
                                      ];
                                      echo form_label($person->$field_name, $field_id_data, $attributes);
                                      
                                      //Piilokenttä vanhaa arvoa varten
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' =>  $person->$field_name,
                                          'class' => $field_name_old
                                      ];
                                      echo form_input($data_hidden);
                                      $personid = $person->$field_name;
                                      ?>
                                    </td>
                                    <?php
                                    break;
                                    
                                case "person_group": ?>
                                    <td id="<?php echo $field_id_data; ?>"> 
                                      <?php
                                      //Muodosta ryhmätunnus ja piilota se
                                      preg_match("|\d+|", $person->$field_name, $matches);
                                      $field_id_data2 = "group_id" . $rowidx;
                                      $field_name_data2 = "group_id[]";
                                      $field_name_old_data2 = "group_id_old[]";
                                      
                                      $field_input_name_data2 = "input_group_id" . $rowidx;
                                      $field_input_name_old_data2 = "input_old_group_id" . $rowidx;
                                      $field_name2 =  "group_id";
                                      $field_name_old2 =  "group_id_old";
                                      
                                      //Piilokenttä uutta arvoa varten
                                      $data2 = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_data2,
                                          'name'  => $field_name_data2,
                                          'value' =>  $matches[0],
                                          'class' => $field_name2
                                      ];
                                      echo form_input($data2);
                                      
                                      $data_hidden2 = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_data2,
                                          'name'  => $field_name_old_data2,
                                          'value' =>  $matches[0],
                                          'class' => $field_name_old2
                                      ];
                                      echo form_input($data_hidden2);
                                      
                                      //Editoitava kenttä
                                      $js = [
                                          'id'       => $field_input_name_id,
                                          'class' => 'group_select_input',
                                          'onChange' => "jsGroupChance(this, " . $field_input_name_data2 .", " . $personid . ")"
                                      ];

                                      echo form_dropdown(
                                          $field_input_name_id,
                                          $group_options,
                                          $person->$field_name,
                                          $js
                                      );
                                      //Piilokenttä vanhaa arvoa varten
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' =>  $person->$field_name,
                                          'class' => $field_name_old
                                      ];
                                      echo form_input($data_hidden);
                                      ?>
                                    </td>
                                    <?php
                                    break;
                                    
                                case "person_leader": ?>
                                    <td id="<?php echo $field_id_data; ?>">
                                      <?php 
                                      //Piilokenttä uutta arvoa varten
                                      $data = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_id,
                                          'name'  => $field_name_data,
                                          'value' => $person->$field_name,
                                          'class' => $field_name
                                      ];
                                      echo form_input($data);
                              
                                      //Editoitava kenttä
                                      $field_input_name_data2 = "input_overseer_id" . $rowidx;
                                      $js = [
                                          'id'       => $field_input_name_data2,
                                          'class' => 'group_overseer_select_input',
                                          'onChange' => "jsOverseerChance(this, " . $field_input_name_id .", " . $personid. ")"
                                      ];
                                      
                                      echo form_dropdown($field_input_name_data2, $overseers, $person->$field_name, $js);
                                      
                                      //Piilokenttä vanhaa arvoa varten
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' => $person->$field_name,
                                          'class' => $field_name_old
                                      ];
                                      echo form_input($data_hidden);
                                      ?> 
                                    </td>
                                    <?php
                                    break;
                                    
                                case "person_count": ?>
                                    <td id="<?php echo $field_id_data; ?>"> 
                                      <?php
                                      if (empty($person->$field_name)) {
                                          $delete_url = base_url("delete_person") 
                                            . '?id=' . urlencode($person->person_id);

                                          if ($filter !== '') {
                                            $delete_url .= '&filter=' . urlencode($filter);
                                          }
                                      
                                          ?>
                                          <a href="#" class="delete-link-row" onclick="confirmDelete('<?php echo $person->person_name; ?>', '<?php echo $person->person_lastname; ?>', '<?php echo $delete_url; ?>'); return false;">
                                              Poista
                                          </a>
                                      <?php } ?>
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
                                          'value' =>  $person->$field_name,
                                          'class' => $field_name
                                      ];
                                      echo form_input($data);
                                      
                                      //Piilokenttä vanhaa arvoa varten
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' =>  $person->$field_name,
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
                <?php } //foreach persons ?>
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
          <span id="tableRowUnit"><?= $num_results == 1 ? 'henkilö' : 'henkilöä' ?></span>.
        </span>
      </div>
      <div class="bottomButtons">
        <input type="button"
               value="Raportti"
               class="btnAction"
               onclick="personMaintenanceToPDF()" />
      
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


function jsGroupChance(selectObject,fieldObject, personId) {
	var selectedString = selectObject.value;
	var selectedGroupId = selectedString.match(/\d+/g);
	selectedGroupId = Number(selectedGroupId);
	document.getElementById(fieldObject.id).value = selectedGroupId;
}

function jsOverseerChance(selectObject,fieldObject, personId) {
	var selectedString = selectObject.value;
	document.getElementById(fieldObject.id).value = selectedString;
}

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

function confirmDelete(personName, personLastname, deleteUrl) {

	document.getElementById('confirmLine1').innerHTML =
	    'Olet poistamassa henkilöä <span class="bold-area">' + personName + ' ' + personLastname + '</span>.';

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
    const code = document.getElementById("groupCodeChkBoxChooser").value;
    const filter = document.getElementById("filterString").value;

    const base = document.getElementById("displayBaseUrl").value;

    const url = new URL(base, window.location.origin);

    url.searchParams.set("group_limit_sel", code);

    if (filter) {
        url.searchParams.set("filter", filter);
    } else {
        url.searchParams.delete("filter");
    }

    return url.toString();
}

function onGroupCodeChange() {
    window.location.href = buildUrl();
}

function clearAndReset() {
    // Ohjataan perustilaan
    window.location.href = "<?php echo base_url('persons'); ?>";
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
