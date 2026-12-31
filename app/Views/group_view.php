<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>TerritoryServant - Ylläpito</title>
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/navbar.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url("assets/css/group.css"); ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/territoryServant.css') ?>">
    
  <script src="<?php echo base_url("assets/javascript/territoriesToPDF.js"); ?>"></script> 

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
    $yllapito_nakyma = "groups";
    session()->set('sivutunnus', $sivu_tunnus);
    ?>
    <?= view('common/navbar', ['yllapito_nakyma' => $yllapito_nakyma]) ?>

   <div class="headerArea">
      <!-- Asetetaan sivun pääotsikko -->
      <h1>TerritoryServant - Palvelusryhmien ylläpito</h1>
    </div>

    <div class="filterArea">
      <div class="selectortable">
          <!-- Etsi / Rajaa -->
          <div class="selector-column selector-filter">
              <label for="filterString">Etsi / Rajaa</label>

              <input type="search"
                     id="filterString"
                     data-singular="ryhmä"
                     data-plural="ryhmää"
                     placeholder="Filter"
                     value="<?= esc($filter) ?>">

              <?php
              $display_baseurl = base_url("groups")
                  . "?sort_by=" . $sort_by
                  . "&sort_order=" . $sort_order;
              ?>

      		    <input type="hidden" id="displayBaseUrl" 
                    value="<?php echo $display_baseurl; ?>" />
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
            'id' => 'group_update_form',
            'class' => 'maintenance_form'
        ];

        echo form_open('check_group_update', $attributes);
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

                      $hdrurl = base_url('groups')
                          . '?sort_by=' . $field_name
                          . '&sort_order=' . $new_order;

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
              <?php $rowidx = 0; $groupid = 0; ?>
              <?php foreach ($groups as $group) { ?>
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
                               case "group_id": ?>
                                   <td id="<?php echo $field_id_data; ?>">
                                    <?php
                                    $attributes = [
                                    'class' => $field_name
                                    ];
                                    echo form_label($group->$field_name, $field_id_data, $attributes);
                                    
                                    $data_hidden = [
                                        'type'  => 'hidden',
                                        'id'    => $field_input_name_old_id,
                                        'name'  => $field_name_old_data,
                                        'value' =>  $group->$field_name,
                                        'class' => $field_name_old
                                    ];
                                    echo form_input($data_hidden);
                                    $groupid = $group->$field_name;
                                    ?>
                                   </td>
                                   <?php
                                   break;
                                   
                               case "person_count": ?>
                                    <td id="<?php echo $field_id_data; ?>"> 
                                      <?php
                                      if (empty($group->$field_name)) {
                                        if (empty($group->group_events)) {
                                            //Poisto vain, jos person_count tai group_events on tyhjä
                                          $delete_url = base_url("delete_group") 
                                            . '?id=' . urlencode($group->group_id);

                                          if ($filter !== '') {
                                            $delete_url .= '&filter=' . urlencode($filter);
                                          }
                                      
                                          ?>
                                          <a href="#" class="delete-link-row" onclick="confirmDelete('<?php echo $group->group_id; ?>', '<?php echo $group->group_name; ?>', '<?php echo $delete_url; ?>'); return false;">
                                              Poista
                                          </a>
                                        <?php } else { 
                                            $attributes = [
                                                'class' => $field_name,
                                                'disabled' => 'true'
                                            ];
                                            echo form_label("Poista", $field_id_data, $attributes);
                                        } 
                                      }
                                     ?>
                                    </td>
                                   <?php
                                   break;
                                   
                               default: ?>
                                    <td id="<?php echo $field_id_data; ?>">
                                      <?php
                                      $data = [
                                      'type'  => 'text',
                                      'id'    => $field_input_name_id,
                                      'name'  => $field_name_data,
                                      'value' =>  $group->$field_name,
                                      'class' => $field_name
                                      ];
                                      
                                      echo form_input($data);
                                      
                                      $data_hidden = [
                                          'type'  => 'hidden',
                                          'id'    => $field_input_name_old_id,
                                          'name'  => $field_name_old_data,
                                          'value' =>  $group->$field_name,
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
               <?php } //foreach groups ?>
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
 
            <div class="buttons-center">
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
          <span id="tableRowUnit"><?= $num_results == 1 ? 'ryhmä' : 'ryhmää' ?></span>.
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

function confirmDelete(groupId, groupName, deleteUrl) {

	document.getElementById('confirmLine1').innerHTML =
	    'Olet poistamassa henkilöä <span class="bold-area">' + groupId + ' ' + groupName + '</span>.';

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
    const filter = document.getElementById("filterString").value;

    const base = document.getElementById("displayBaseUrl").value;

    const url = new URL(base, window.location.origin);

    if (filter) {
        url.searchParams.set("filter", filter);
    } else {
        url.searchParams.delete("filter");
    }

    return url.toString();
}

function clearAndReset() {
    // Ohjataan perustilaan
    window.location.href = "<?php echo base_url('groups'); ?>";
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
