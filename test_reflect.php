<?php
#[Attribute] class Layout { public function __construct($name) {echo "Layout: $name\n";} }
class Component {}
$a = new #[Layout('layouts.guest')] class extends Component {};

$ref = new ReflectionClass(get_class($a));
$attrs = $ref->getAttributes();
echo "Attributes count: " . count($attrs) . "\n";
print_r($attrs);
