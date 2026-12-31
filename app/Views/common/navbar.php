<nav class="alue_navbar">
  <?php $sivu_tunnus = session()->get('sivutunnus');  ?>
  <?php $dropbtn_classes_base = "dropbtn" ?>

  <?php $base_url = base_url("/") ?>
  <input type="hidden" id="baseUrl" value="<?= base_url() ?>" />

  <?php

  $active_view = $yllapito_nakyma ?? null;

  $stack_keys = [
      'maintenance' => 'undo_redo_terr_edit',
      'persons'     => 'undo_redo_person_edit',
      'groups'      => 'undo_redo_group_edit'
  ];

  $previous_view = session()->get('active_maintenance_view');

  // Jos poistutaan ylläpitonäkymästä toiselle sivulle,
  // tyhjennetään kaikki kolme pinoa.
  if ($active_view === null && $previous_view !== null) {

      foreach ($stack_keys as $session_key) {
          session()->remove($session_key);
      }
  }
  // Jos siirrytään ylläpitonäkymästä toiseen,
  // tyhjennetään vain poistuvan näkymän pino.
  elseif (
      $active_view !== null &&
      $previous_view !== null &&
      $active_view !== $previous_view
  ) {
      session()->remove($stack_keys[$previous_view]);
  }

  // Tallennetaan nykyinen näkymä.
  session()->set(
      'active_maintenance_view',
      isset($stack_keys[$active_view]) ? $active_view : null
  );

  ?>

    <div class="nav_wrapper">
      <ul class="wrapper-navbar">
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "1") { $dropbtn_classes = $dropbtn_classes_base . " active"; } else { $dropbtn_classes = $dropbtn_classes_base; } ?>
            <a href="<?php echo base_url("/"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">
                <div class="tooltip">Etusivu
                  <span class="tooltiptext">Tervetuloa!</span>
                </div>
              </button>
            </a>
            <div class="dropdown-content">
              <div class="nav-sub">
                <ul class="nav-sub-linklist">
                <?php $frontpage_sub_url = base_url("display")
                      . "?sort_by=" . 'terr_group'
                      . "&sort_order=" . 'asc'
                      . "&chk=" . '1'
                      . "&date=" . '1'
                      . "&filter=" . '';
                  ?>
                  <li><a class="nav-sub-link" href="<?php echo $frontpage_sub_url ?>">Alueryhmittäin</a></li>
                </ul>
              </div>
            </div>
          </div>
        </li>
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "2") { $dropbtn_classes = $dropbtn_classes_base . " active"; } else { $dropbtn_classes = $dropbtn_classes_base; } ?>
            <a href="<?php echo base_url("display"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">
                <div class="tooltip">Seuranta
                  <span class="tooltiptext">Alueet - seuranta ja merkitseminen</span>
                </div>
              </button>
            </a>
            <div class="dropdown-content">
              <div class="nav-sub">
                <ul class="nav-sub-linklist">
                  <li><a class="nav-sub-link" href="<?php echo base_url("markExhort"); ?>">Merkitsemiskehotuslistat</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("returnExhort"); ?>">Palauttamiskehotuslistat</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("circuitReport"); ?>">Kv-raportti</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("statistics"); ?>">Tilastotiedot</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("pieChart"); ?>">Piirakkakuvio</a></li>
                  <?php 
                    $todayDate = new DateTime(); // today
                    $cvwEndDate = new DateTime(session()->get('circuitWeekEnd'));
                    //Toggle circuit week start in searches only if circuit week is coming
                    if ($cvwEndDate > $todayDate) { ?>
                      <li><a href="#" class="link"><input type="checkbox" id="cweek_check_id" name="cweek_check" value="<?php echo session()->get('limit_date_sw'); ?>" <?php if (!empty(session()->get('limit_date_sw'))) { ?>checked <?php } ?>>Kierrosviikon alusta</a></li>
                  <?php } ?>
                </ul>
              </div>
            </div>
          </div>
        </li>
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "3") { $dropbtn_classes = $dropbtn_classes_base . " active"; } else { $dropbtn_classes = $dropbtn_classes_base; } ?>
            <a href="<?php echo base_url("eventView"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">
                <div class="tooltip">Tapahtumat
                  <span class="tooltiptext">Alueet - Kirjanpito</span>
                </div>
              </button>
            </a>
            <div class="dropdown-content">
              <div class="nav-sub">
                <ul class="nav-sub-linklist">
                  <li><a class="nav-sub-link" href="<?php echo base_url("bookkeepingView"); ?>">Koko kirjanpito</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("deleteEvents"); ?>">Poista tapahtumia</a></li>
                </ul>
              </div>
            </div>
          </div>
        </li>
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "4") 
              { 
                $dropbtn_classes = $dropbtn_classes_base . " active";
              } 
              else 
              { 
                $dropbtn_classes = $dropbtn_classes_base; 
                session()->set('maintenance_initialized', false); // Reset maintenance view state when leaving the maintenance page
              } 
            ?>
            <a href="<?php echo base_url("maintenance"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">
                <div class="tooltip">Ylläpito
                  <span class="tooltiptext">Tiedot - Ylläpito</span>
                </div>
              </button>
            </a>
            <div class="dropdown-content">
              <div class="nav-sub">
                <ul class="nav-sub-linklist">
                  <li><a class="nav-sub-link" href="<?php echo base_url("persons"); ?>">Henkilötiedot</a></li>
                  <li><a class="nav-sub-link" href="<?php echo base_url("groups"); ?>">Ryhmät</a></li>
                </ul>
              </div>
            </div>
          </div>
        </li>
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "5") { $dropbtn_classes = $dropbtn_classes_base . " active"; } else { $dropbtn_classes = $dropbtn_classes_base; } ?>
            <a href="<?php echo base_url("index.php/Settings_controller/display"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">
                <div class="tooltip">Asetukset
                  <span class="tooltiptext">Ohjelman asetukset</span>
                </div>
              </button>
            </a>
          </div>
        </li>
        <li class="navbar-item">
          <div class="dropdown">
            <?php if ($sivu_tunnus == "7") { $dropbtn_classes = $dropbtn_classes_base . " active"; } else { $dropbtn_classes = $dropbtn_classes_base; } ?>
              <a href="<?php echo base_url("index.php/territory_controller/display_about"); ?>" >
              <button class="<?php echo $dropbtn_classes; ?>">Tietoja</button>
            </a>
          </div>
        </li>
      </ul>
    </div>
</nav>

<script type="text/javascript">

$(document).ready(function() {
    $('#cweek_check_id').change(function() {
        if (!this.checked) {
            $('#cweek_check_id').val('0');
        } else {
            $('#cweek_check_id').val('1');
        }

        var val = this.value;
        var str = document.getElementById("baseUrl").value;
        str = str.replace(/\/$/, "");
        str = str + "/circuit_week_start/" + val;

        $(".link").attr('href', str);
    });

    // Linkin asetus alussa
    var val = '0';
    var str = document.getElementById("baseUrl").value;
    str = str.replace(/\/$/, "");
    str = str + "/circuit_week_start/" + val;

    $(".link").attr('href', str);
});
</script>

