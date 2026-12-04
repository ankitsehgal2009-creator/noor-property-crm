<?php
defined('ABSPATH') || exit;

abstract class Noor_PC_Divi_Module extends ET_Builder_Module
{
    public $vb_support = 'partial';

    protected $module_credits = array('module_uri' => '', 'author' => 'Er. Ankit Sehgal', 'author_uri' => '');

    public function get_advanced_fields_config()
    {
        return array(
            'fonts'          => array(
                'title' => array('label' => __('Titles', 'noor-property'), 'css' => array('main' => '%%order_class%% .noor-card-title, %%order_class%% .noor-title, %%order_class%% .noor-h2, %%order_class%% .noor-h3')),
                'body'  => array('label' => __('Text', 'noor-property'), 'css' => array('main' => '%%order_class%% .noor')),
                'price' => array('label' => __('Price', 'noor-property'), 'css' => array('main' => '%%order_class%% .noor-price')),
            ),
            'background'     => array('css' => array('main' => '%%order_class%%')),
            'borders'        => array('default' => array('css' => array('main' => array('border_radii' => '%%order_class%% .noor-card, %%order_class%% .noor-box, %%order_class%% .noor-search', 'border_styles' => '%%order_class%% .noor-card, %%order_class%% .noor-box')))),
            'box_shadow'     => array('default' => array('css' => array('main' => '%%order_class%% .noor-card'))),
            'button'         => array('button' => array('label' => __('Button', 'noor-property'), 'css' => array('main' => '%%order_class%% .noor-btn'), 'box_shadow' => false)),
            'margin_padding' => array('css' => array('important' => 'all')),
            'text'           => false,
        );
    }

    protected function opt($key, $default = '')
    {
        return isset($this->props[$key]) && $this->props[$key] !== '' ? $this->props[$key] : $default;
    }

    protected function accent_css($render_slug)
    {
        $c = $this->opt('accent');
        if ($c) {
            ET_Builder_Element::set_style($render_slug, array('selector' => '%%order_class%% .noor', 'declaration' => '--noor-accent:' . esc_attr($c) . ';'));
        }
    }

    protected function accent_field()
    {
        return array('accent' => array('label' => __('Accent colour', 'noor-property'), 'type' => 'color-alpha', 'custom_color' => true, 'tab_slug' => 'advanced', 'toggle_slug' => 'noor_colors',
            'description' => __('Leave empty to use the colour from the CRM.', 'noor-property')));
    }

    public function get_settings_modal_toggles()
    {
        return array('general' => array('toggles' => array('main_content' => __('Listings', 'noor-property'))), 'advanced' => array('toggles' => array('noor_colors' => __('NOOR colours', 'noor-property'))));
    }
}

class Noor_PC_Divi_Grid extends Noor_PC_Divi_Module
{
    public $slug = 'et_pb_noor_properties';

    public function init()
    {
        $this->name = esc_html__('NOOR Properties grid', 'noor-property');
        $this->icon = 'n';
    }

    public function get_fields()
    {
        return array(
            'type'      => array('label' => __('Property types', 'noor-property'), 'type' => 'text', 'toggle_slug' => 'main_content', 'description' => __('e.g. plot,flat — empty for all', 'noor-property')),
            'purpose'   => array('label' => __('For', 'noor-property'), 'type' => 'select', 'options' => array('' => __('Sale and rent', 'noor-property'), 'sale' => __('Sale', 'noor-property'), 'rent' => __('Rent', 'noor-property')), 'toggle_slug' => 'main_content'),
            'sector'    => array('label' => __('Area / sector', 'noor-property'), 'type' => 'text', 'toggle_slug' => 'main_content'),
            'featured'  => array('label' => __('Only featured', 'noor-property'), 'type' => 'yes_no_button', 'options' => array('off' => __('No', 'noor-property'), 'on' => __('Yes', 'noor-property')), 'default' => 'off', 'toggle_slug' => 'main_content'),
            'limit'     => array('label' => __('How many', 'noor-property'), 'type' => 'range', 'range_settings' => array('min' => 1, 'max' => 48, 'step' => 1), 'default' => '9', 'toggle_slug' => 'main_content'),
            'columns'   => array('label' => __('Columns', 'noor-property'), 'type' => 'select', 'options' => array('1' => '1', '2' => '2', '3' => '3', '4' => '4'), 'default' => '3', 'toggle_slug' => 'main_content'),
            'sort'      => array('label' => __('Order', 'noor-property'), 'type' => 'select', 'options' => array('' => __('Featured first', 'noor-property'), 'newest' => __('Newest', 'noor-property'), 'price_asc' => __('Price: low to high', 'noor-property'), 'price_desc' => __('Price: high to low', 'noor-property'), 'area_desc' => __('Biggest first', 'noor-property')), 'toggle_slug' => 'main_content'),
            'status'    => array('label' => __('Show', 'noor-property'), 'type' => 'select', 'options' => array('' => __('Available', 'noor-property'), 'sold' => __('Sold (success stories)', 'noor-property'), 'all' => __('All', 'noor-property')), 'toggle_slug' => 'main_content'),
            'paginate'  => array('label' => __('Page numbers', 'noor-property'), 'type' => 'yes_no_button', 'options' => array('off' => __('No', 'noor-property'), 'on' => __('Yes', 'noor-property')), 'default' => 'off', 'toggle_slug' => 'main_content'),
            'use_query' => array('label' => __('Follow the search form', 'noor-property'), 'type' => 'yes_no_button', 'options' => array('off' => __('No', 'noor-property'), 'on' => __('Yes', 'noor-property')), 'default' => 'on', 'toggle_slug' => 'main_content'),
        ) + $this->accent_field();
    }

    public function render($attrs, $content = null, $render_slug = '')
    {
        $this->accent_css($render_slug);
        return Noor_PC_Render::grid(array('type' => $this->opt('type'), 'purpose' => $this->opt('purpose'), 'sector' => $this->opt('sector'), 'featured' => $this->opt('featured') === 'on',
            'limit' => (int) $this->opt('limit', 9), 'columns' => (int) $this->opt('columns', 3), 'sort' => $this->opt('sort'), 'status' => $this->opt('status'), 'ids' => '',
            'paginate' => $this->opt('paginate') === 'on', 'use_query' => $this->opt('use_query', 'on') === 'on', 'empty' => ''));
    }
}

class Noor_PC_Divi_Search extends Noor_PC_Divi_Module
{
    public $slug = 'et_pb_noor_search';

    public function init()
    {
        $this->name = esc_html__('NOOR Property search', 'noor-property');
        $this->icon = 'U';
    }

    public function get_fields()
    {
        return array(
            'button' => array('label' => __('Button text', 'noor-property'), 'type' => 'text', 'default' => __('Search', 'noor-property'), 'toggle_slug' => 'main_content'),
            'bhk'    => array('label' => __('Show BHK', 'noor-property'), 'type' => 'yes_no_button', 'options' => array('off' => __('No', 'noor-property'), 'on' => __('Yes', 'noor-property')), 'default' => 'on', 'toggle_slug' => 'main_content'),
            'action' => array('label' => __('Results page link', 'noor-property'), 'type' => 'text', 'toggle_slug' => 'main_content', 'description' => __('Empty = the Properties page', 'noor-property')),
        ) + $this->accent_field();
    }

    public function render($attrs, $content = null, $render_slug = '')
    {
        $this->accent_css($render_slug);
        return Noor_PC_Render::search(array('button' => $this->opt('button'), 'bhk' => $this->opt('bhk', 'on') === 'on', 'action' => $this->opt('action')));
    }
}

class Noor_PC_Divi_Property extends Noor_PC_Divi_Module
{
    public $slug = 'et_pb_noor_property';

    public function init()
    {
        $this->name = esc_html__('NOOR Property details', 'noor-property');
        $this->icon = 'X';
    }

    public function get_fields()
    {
        return array('slug' => array('label' => __('Fixed listing (optional)', 'noor-property'), 'type' => 'text', 'toggle_slug' => 'main_content',
            'description' => __('Empty = the listing in the page address (/property/…/). On the Property page leave this empty.', 'noor-property'))) + $this->accent_field();
    }

    public function render($attrs, $content = null, $render_slug = '')
    {
        $this->accent_css($render_slug);
        return Noor_PC_Render::property($this->opt('slug') ?: Noor_PC_Router::current_slug());
    }
}

class Noor_PC_Divi_Enquiry extends Noor_PC_Divi_Module
{
    public $slug = 'et_pb_noor_enquiry';

    public function init()
    {
        $this->name = esc_html__('NOOR Enquiry form', 'noor-property');
        $this->icon = 'H';
    }

    public function get_fields()
    {
        $yn = array('off' => __('No', 'noor-property'), 'on' => __('Yes', 'noor-property'));
        return array(
            'title'    => array('label' => __('Title', 'noor-property'), 'type' => 'text', 'default' => __('Send an enquiry', 'noor-property'), 'toggle_slug' => 'main_content'),
            'button'   => array('label' => __('Button text', 'noor-property'), 'type' => 'text', 'default' => __('Send', 'noor-property'), 'toggle_slug' => 'main_content'),
            'email'    => array('label' => __('Ask for email', 'noor-property'), 'type' => 'yes_no_button', 'options' => $yn, 'default' => 'off', 'toggle_slug' => 'main_content'),
            'visit'    => array('label' => __('“I want a site visit” box', 'noor-property'), 'type' => 'yes_no_button', 'options' => $yn, 'default' => 'on', 'toggle_slug' => 'main_content'),
            'campaign' => array('label' => __('Campaign name (shown on the lead)', 'noor-property'), 'type' => 'text', 'toggle_slug' => 'main_content'),
        ) + $this->accent_field();
    }

    public function render($attrs, $content = null, $render_slug = '')
    {
        $this->accent_css($render_slug);
        return Noor_PC_Render::enquiry(array('title' => $this->opt('title'), 'button' => $this->opt('button'), 'email' => $this->opt('email') === 'on', 'visit' => $this->opt('visit', 'on') === 'on',
            'campaign' => $this->opt('campaign'), 'property' => Noor_PC_Router::current_slug()));
    }
}

class Noor_PC_Divi_Areas extends Noor_PC_Divi_Module
{
    public $slug = 'et_pb_noor_areas';

    public function init()
    {
        $this->name = esc_html__('NOOR Areas', 'noor-property');
        $this->icon = 'R';
    }

    public function get_fields()
    {
        return array('limit' => array('label' => __('How many', 'noor-property'), 'type' => 'range', 'range_settings' => array('min' => 1, 'max' => 60, 'step' => 1), 'default' => '12', 'toggle_slug' => 'main_content')) + $this->accent_field();
    }

    public function render($attrs, $content = null, $render_slug = '')
    {
        $this->accent_css($render_slug);
        return Noor_PC_Render::areas(array('limit' => (int) $this->opt('limit', 12)));
    }
}

new Noor_PC_Divi_Grid();
new Noor_PC_Divi_Search();
new Noor_PC_Divi_Property();
new Noor_PC_Divi_Enquiry();
new Noor_PC_Divi_Areas();
