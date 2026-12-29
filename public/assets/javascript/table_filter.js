
$(document).ready(function() {

    const $table = $('#table2');
    const $filter = $('#filterString');
    const $filterParam = $('#filter_param');
    const $rowCount = $('#tableRowCount');
    const $rowUnit = $('#tableRowUnit');

    // Jos tarvittavia elementtejä ei löydy, poistutaan.
    if (!$table.length || !$filter.length) {
        return;
    }

    const $rows = $table.find('tbody tr');

    // Rivien suodatus
    function filterTable(searchText) {

        searchText = searchText.trim().toLowerCase();

        $rows.show().filter(function() {

            if (!searchText) {
                return false;
            }

            let found = false;

            // 1. Hae tekstikenttien arvoista
            $(this).find('input:text').each(function() {
                const text = ($(this).val() || '').toLowerCase();

                if (text.includes(searchText)) {
                    found = true;
                    return false;
                }
            });

            // 2. Hae label- ja td-elementtien teksteistä,
            // mutta jätä select-elementit pois
            if (!found) {
                $(this).find('label, td').each(function() {

                    const $clone = $(this).clone();
                    $clone.find('select').remove();

                    const text = $clone.text()
                        .toLowerCase()
                        .replace(/\s+/g, ' ');

                    if (text.includes(searchText)) {
                        found = true;
                        return false;
                    }
                });
            }

            // 3. Hae vain valitun ryhmävaihtoehdon tekstistä
            if (!found) {
                $(this).find('select.group_select_input option:selected').each(function() {
                    const text = $(this).text().toLowerCase();

                    if (text.includes(searchText)) {
                        found = true;
                        return false;
                    }
                });
            }

            // 4. Hae valitun Ryhmänvalvoja-vaihtoehdon tekstistä
            if (!found) {
                $(this).find('select.group_overseer_select_input option:selected').each(function() {
                    const text = $(this).text().toLowerCase();

                    if (text.includes(searchText)) {
                        found = true;
                        return false;
                    }
                });
            }            
            return !found;

        }).hide();

        return $rows.filter(":visible").length;
    }

    // Laske rivit ja päivitä näyttö
    function updateTable(searchText) {

        const rowCount = filterTable(searchText);

        if ($rowCount.length) {
            $rowCount.text(rowCount);
        }

        if ($rowUnit.length) {
            $rowUnit.text(
                rowCount == 1
                    ? $filter.data('singular')
                    : $filter.data('plural')
            );
        }

        // Vuororaidoitus
        let k = 0;

        $rows.filter(':visible').each(function() {
            $(this).css(
                'background-color',
                k++ % 2 ? '#eee' : 'white'
            );
        });
    }

    // Hakukentän muuttuminen
    $filter.on('input', function() {

        const searchText = $(this).val().toLowerCase();

        updateTable(searchText);

        if ($filterParam.length) {
            $filterParam.val(searchText);
        }

        // Päivitä URL heti hakutekstin muuttuessa
        const url = new URL(window.location.href);

        if (searchText) {
            url.searchParams.set('filter', searchText);
        } else {
            url.searchParams.delete('filter');
        }

        window.history.replaceState(null, '', url);
    });

    // Päivitä URL, kun suodatuskentästä poistutaan
    $filter.on('change', function() {

        const searchText = $(this).val().toLowerCase();
        const url = new URL(window.location.href);

        if (searchText) {
            url.searchParams.set('filter', searchText);
        } else {
            url.searchParams.delete('filter');
        }

        window.history.replaceState(null, '', url);
    });

    // Alustetaan suodatus sivun latautuessa
    const initialSearch = $filterParam.length
        ? $filterParam.val().toLowerCase()
        : $filter.val().toLowerCase();

    $filter.val(initialSearch);

    updateTable(initialSearch);
});
