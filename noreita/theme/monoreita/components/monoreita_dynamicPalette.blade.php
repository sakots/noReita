<form name="Palette">
  @if (in_array($tool, ['neo', 'sneo'], true))
    <fieldset class="fit-controls">
      <legend>FIT!</legend>
      <input class="button" type="button" value="← FIT →" data-fit-start aria-expanded="false" aria-controls="appstage">
      <input class="button" type="button" value="{{ $ui['fit_exit'] }}" data-fit-exit>
    </fieldset>
  @endif
  @if ($tool == 'neo')
    <fieldset>
      <legend>TOOL</legend>
      <input class="button" type="button" value="{{ $ui['tool_left'] }}" onclick="Neo.setToolSide(true)">
      <input class="button" type="button" value="{{ $ui['tool_right'] }}" onclick="Neo.setToolSide(false)">
      {{ $ui['stabilizer'] }}
      <select onchange="Neo.setStabilizeLevel(this.value)">
        <option value="0" selected>0</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
      </select>
    </fieldset>
  @endif
  <fieldset>
    <legend>PALETTE</legend>
    <select class="form palette_set" name="select" size="13" onChange="setPalette()" id="palnames">
      <option>{{ $ui['palette_temporary'] }}</option>
      @if ($dynp)
        {!!$dynp!!}
      @endif
    </select><br>
    <input class="button" type="button" value="{{ $ui['palette_save'] }}" onClick="PaletteSave()"><br>
    <input class="button" type="button" value="{{ $ui['palette_new'] }}" onClick="PaletteNew()">
    <input class="button" type="button" value="{{ $ui['palette_change'] }}" onClick="PaletteRenew()">
    <input class="button" type="button" value="{{ $ui['delete'] }}" onClick="PaletteDel()"><br>
    <input class="button" type="button" value="{{ $ui['palette_lighter'] }}" onClick="P_Effect(10)">
    <input class="button" type="button" value="{{ $ui['palette_darker'] }}" onClick="P_Effect(-10)">
    <input class="button" type="button" value="{{ $ui['palette_invert'] }}" onClick="P_Effect(255)">
  </fieldset>
  <fieldset>
    <legend>MATRIX</legend>
    <form>
      <select class="form" name="m_m">
        <option value="0">{{ $ui['matrix_all'] }}</option>
        <option value="1">{{ $ui['matrix_current'] }}</option>
        <option value="2">{{ $ui['matrix_add'] }}</option>
      </select>
      <input type="button" class="button" name="m_g" value="GET" onclick="PaletteMatrixGet()">
      <input type="button" class="button" name="m_h" value="SET" onclick="PaletteMatrixSet()">
      <input type="button" class="button" name="1" value=" ? " onclick="PaletteMatrixHelp()"><br>
      <textarea class="form" name="setr" rows="1" cols="13" onmouseover="this.select()"></textarea>
    </form>
  </fieldset>
  <fieldset>
    <legend>COLOR</legend>
    <input id="neo-colorPicker" class="colorPicker" type="color" oninput="Neo.setColor(this.value)">
  </fieldset>
  <fieldset>
    <legend>GRADATION</legend>
    <form name="grad">
      <input type="checkbox" name="view" onclick="showHideLayer()">
      <input type="button" class="button" value=" OK " onclick="ChangeGrad()">
      <br>
      <select class="form" name="p_st" onchange="GetPalette()">
        <option>1</option>
        <option>2</option>
        <option>3</option>
        <option>4</option>
        <option>5</option>
        <option>6</option>
        <option>7</option>
        <option>8</option>
        <option>9</option>
        <option>10</option>
        <option>11</option>
        <option>12</option>
        <option>13</option>
        <option>14</option>
      </select>
      <input class="form gradation" type="text" name="pst" size="8" onkeypress="Change_()" onchange="Change_()" maxlength="6" pattern="^[0-9a-fA-F]{6}$">
      <input type="color" class="colorPicker" onchange="ColorPickerToGradation(this, 'pst')"><br>
      <select class="form" name="p_ed" onchange="GetPalette()">
        <option>1</option>
        <option>2</option>
        <option>3</option>
        <option>4</option>
        <option>5</option>
        <option>6</option>
        <option>7</option>
        <option>8</option>
        <option>9</option>
        <option>10</option>
        <option>11</option>
        <option selected>12</option>
        <option>13</option>
        <option>14</option>
      </select>
      <input class="form gradation" type="text" name="ped" size="8" onkeypress="Change_()" onchange="Change_()" maxlength="6" pattern="^[0-9a-fA-F]{6}$">
      <input type="color" class="colorPicker" onchange="ColorPickerToGradation(this, 'ped')">
      <div id="psft" style="position:absolute;width:100px;height:30px;z-index:1;left:5px;top:10px;"></div>
    </form>
  </fieldset>
  <p class="c">DynamicPalette &copy;NoraNeko</p>
</form>
