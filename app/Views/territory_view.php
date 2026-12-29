<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <?php //Asetetaan sivun pääotsikko
	$sivu_tunnus = session()->get('sivutunnus');
  ?>

  <?php if ($sivu_tunnus == "1") { ?>
       <title>TerritoryServant - Etusivu</title>
  <?php } else { ?>
       <title>TerritoryServant - Seuranta</title>
  <?php } ?>
 
 
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/navbar.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/territory.css') ?>">
  <link rel="stylesheet" type="text/css" href="<?= base_url('assets/css/territoryServant.css') ?>">

  <script src="<?= base_url('assets/javascript/territoriesToPDF.js') ?>"></script>
  
  <!--link jquery ui css-->
  <link type="text/css" rel="stylesheet" href="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.css') ?>">

  <!--load jquery-->
  <script src="<?= base_url('assets/javascript/jquery-1.10.2.js') ?>"></script>
  <!--load jquery ui js file-->
  <script src="<?= base_url('assets/jquery-ui-1.12.1/jquery-ui.js') ?>"></script>

  <script src="<?= base_url('assets/javascript/table_filter.js') ?>"></script>  
  
</head>

<body>

  <div class="wrapper">
    <?= view('common/navbar') ?>

    <div class="headerArea">
      <?php 
        // Asetetaan navigointipalkki ja sivu aktiiviseksi
        if ($sivu_tunnus == "1") { ?>
          <h1>Tervetuloa käyttämään TerritoryServant-aluetietojärjestelmää!</h1>
          <h2>Suosittele näitä alueita tänään</h2>
      <?php } else { ?>
        <h1>TerritoryServant - Aluekorttien merkintä ja seuranta</h1>
      <?php } ?>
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
              $display_baseurl = base_url("display")
                  . "?sort_by=" . $sort_by
                  . "&sort_order=" . $sort_order;
              ?>

              <input type="hidden" id="displayBaseUrl"
                    value="<?= $display_baseurl ?>">

              <input type="hidden" id="filter_param"
                    value="<?= $filter ?>">

              <input type="hidden" id="base_update_url"
                    value="<?= base_url('update') ?>">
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

          <!-- Lainassa -->
          <div class="selector-column selector-borrow">
              <label for="borrowChkBoxChooser">Lainassa</label>

              <input type="hidden" id="selChkBoxOld"
                    value="<?= $chkbox_sel ?>">

              <select id="borrowChkBoxChooser"
                      onchange="onBorrowOptionChange()">
                  <option value="0" <?= $chkbox_sel == "0" ? 'selected' : '' ?>>
                      Kaikki
                  </option>
                  <option value="1" <?= $chkbox_sel == "1" ? 'selected' : '' ?>>
                      Seurakunnassa
                  </option>
                  <option value="2" <?= $chkbox_sel == "2" ? 'selected' : '' ?>>
                      Lainassa
                  </option>
              </select>
          </div>

          <!-- Käyty pvm -->
          <div class="selector-column selector-date">
              <label for="borrowDateChooser">Käyty pvm</label>

              <input type="hidden" id="selDateOld"
                    value="<?= $date_sel ?>">

              <select id="borrowDateChooser"
                      onchange="onBorrowRangeOptionChange()">
                  <option value="0" <?= $date_sel == "0" ? 'selected' : '' ?>>
                      Kaikki
                  </option>
                  <option value="1" <?= $date_sel == "1" ? 'selected' : '' ?>>
                      Käyty &gt; 12 kk
                  </option>
                  <option value="2" <?= $date_sel == "2" ? 'selected' : '' ?>>
                      Käyty &gt; 4 kk
                  </option>
                  <option value="3" <?= $date_sel == "3" ? 'selected' : '' ?>>
                      Käyty &gt; 6 kk
                  </option>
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
      <div class="content-area">
          <table id="table2" class="table">
              <?php $hide_visit_method = session()->get('hideVisitMethodSwitch'); ?>
              <thead>
                <?php if ($hide_visit_method == 0) {
                        $tooltip = 'Luukutus näkyvissä';
                    } 
                    else if ($hide_visit_method == 1) {
                      $tooltip = 'Luukutus piilossa';
                    }
                    else {
                      $tooltip = '';
                    }
                ?>
  
                <tr>
                  <?php foreach ($display_fields as $field_name => $field_display) { ?>
                    <?php switch ($field_name) {
                        case "event_visit_method":
                            break;
                        default: ?>
                          <?php
                      $th_class = 'tooltip-cell';

                      if ($sort_by == $field_name) {
                        $th_class .= ' sort_' . $sort_order;
                      }
                    ?>

                  <th class="<?php echo $th_class; ?>">

                    <span>
                      <?php $hdrurl = base_url("display")
                        . "?sort_by=" . $field_name
                        . "&sort_order=" . (($sort_order == 'asc' && $sort_by == $field_name) ? 'desc' : 'asc')
                        . "&code=" . $code_sel
                        . "&chk=" . $chkbox_sel
                        . "&date=" . $date_sel
                        . "&filter=" . urlencode($filter);
                      ?>
                      <?php $field_name_old = $field_display . "old";
                            $new_order = ($sort_order == 'asc' && $sort_by == $field_name) ? 'desc' : 'asc';
                      ?>

                      <a id="<?php echo $field_display; ?>"
                        href="#"
                        onclick="return sortBy('<?php echo $field_name; ?>', '<?php echo $new_order; ?>')">
                        <?php echo $field_display; ?>
                      </a>

                      <input type="hidden" id="<?php echo $field_name_old; ?>" value="<?php echo $hdrurl; ?>" />
                    </span>

                      <?php if ($field_name == 'alue_detail') { ?>
                        <span class="tooltip-text">
                          <?php echo htmlspecialchars($tooltip); ?>
                        </span>
                      <?php } ?>
                        
                  </th>
                    <?php
                    break;
                  } ?>
                  <?php } ?>
                </tr>
              </thead>
              <tbody>
                <?php $rowidx = 0; ?>
                  <?php foreach ($alueet as $alue) { ?>
                  <?php if ($hide_visit_method == 0 && $alue->event_visit_method == 1) {
                            $tooltip = 'Käyty viimeksi ' . $alue->alt_event_last_date_returned;
                        } 
                        else if ($hide_visit_method == 1 && $alue->alt_event_visit_method == 1) {
                            $tooltip = 'Käyty luukuttamalla ' . $alue->alt_event_last_date_returned;
                        }
                        else {
                            $tooltip = '';
                        }
                        if ($alue->lainassa == '1') { // Lainassa oleville alueille ei näytetä tooltippiä
                            $tooltip = '';
                        }
                          $rowidx++;
                    ?>
                  <tr>
                    <?php foreach ($display_fields as $field_name => $field_display) { ?>
                      <?php $field_name_data = $field_display . $rowidx ?>
                          <?php $field_input_name_id = $field_display . "input". $rowidx ?>
                            <?php switch ($field_name) {
                              case "lainassa": ?>
                                <td id="<?php echo $field_name_data; ?>">
                                  <input type="checkbox" name="<?php echo $field_input_name_id; ?>" value="Lainassa" disabled
                                      <?php if ($alue->$field_name == "1") { ?>checked<?php } ?>
                                    >
                                </td>
                                    <?php    
                                break;
                              
                              case "alue_code": ?>
                                <?php $terr_url = base_url("update") . "?terr=" . $alue->$field_name . "&filter=" . urlencode($filter); ?>
                                <td id="<?php echo $field_name_data; ?>"> 
                                  <a href="#"
                                    onclick="return openTerritory('<?php echo $alue->$field_name; ?>')">
                                    <?php echo $alue->$field_name; ?>
                                  </a>
                                </td>
                                <?php 
                                break;

                              case "alue_detail": ?>
                                <td class="tooltip-cell" id="<?php echo $field_name_data; ?>">
                                    <?php echo $alue->$field_name; ?>

                                    <?php if ($tooltip != '') { ?>
                                      <span class="tooltip-text">
                                        <?php echo htmlspecialchars($tooltip); ?>
                                      </span>
                                    <?php } ?>
                                  </td>
                                <?php
                                break;

                              case "event_visit_method":
                                break;
                              
                              default: ?>
                                <td id="<?php echo $field_name_data; ?>"> <?php echo $alue->$field_name; ?> </td>
                                <?php
                                break;
                            } ?>
                      <?php } ?>
                  </tr>
                <?php } ?>
             </tbody>
          </table>
      </div ><!-- content-area -->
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
               onclick="territoryListToPDF()" />
      
      </div>
   </div><!-- bottomArea -->
   
  </div><!-- wrapper -->
</body>
<script>

function buildUrl() {
    const code = document.getElementById("terrCodeChkBoxChooser").value;
    const chk  = document.getElementById("borrowChkBoxChooser").value;
    const date = document.getElementById("borrowDateChooser").value;
    const filter = document.getElementById("filterString").value;

    const base = document.getElementById("displayBaseUrl").value;

    const url = new URL(base, window.location.origin);

    url.searchParams.set("code", code);
    url.searchParams.set("chk", chk);
    url.searchParams.set("date", date);

    if (filter) {
        url.searchParams.set("filter", filter);
    } else {
        url.searchParams.delete("filter");
    }

    return url.toString();
}

function onBorrowOptionChange() {
    window.location.href = buildUrl();
}

function onBorrowRangeOptionChange() {
    window.location.href = buildUrl();
}

function onTerritoryCodeChange() {
    window.location.href = buildUrl();
}

function clearAndReset() {
    document.getElementById('filterString').value = '';
    // Ohjataan perustilaan
    window.location.href = "<?php echo base_url('display'); ?>";
}

function sortBy(field, currentOrder) {

    const url = new URL(buildUrl(), window.location.origin);

    url.searchParams.set("sort_by", field);
    url.searchParams.set("sort_order", currentOrder);

    window.location.href = url.toString();

    return false;
}

function openTerritory(code) {

    const filter = document.getElementById("filterString").value;

    const base = document.getElementById("base_update_url").value;

    let url = new URL(base, window.location.origin);

    url.searchParams.set("terr", code);

    if (filter) {
        url.searchParams.set("filter", filter);
    }

    window.location.href = url.toString();

    return false;
}

</script>
</html>
