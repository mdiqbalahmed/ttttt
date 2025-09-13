<?php
if (isset($type)) :
    $this->assign('title', $type->title);
endif;
?>
<style>
    .custom_thead {
        background-image: -webkit-gradient(linear, left top, left bottom, from(#04B057), to(#00A752));
        background-image: -moz-linear-gradient(top, #04B057 0%, #00A752 100%);
        background-image: -o-linear-gradient(top, #04B057 0%, #00A752 100%);
        background-image: -ms-linear-gradient(top, #04B057 0%, #00A752 100%);
        background-image: linear-gradient(top, #04B057 0%, #00A752 100%);
        color: #fff;
    }

    .node_items {
        line-height: normal;
    }

    .nodes {
        margin-top: -1.5rem;
    }
</style>
<div class="nodes">
    <?php
    if (count($nodes) == 0) {
        echo __d('croogo', 'No items found.');
    }
    ?>
    <!-- Bootstrap Table for Tabular  View Notice -->
    <table class="table">
        <thead class="custom_thead">
            <tr>
                <th>Date</th>
                <th>Title</th>
                <th>View</th>
            </tr>
        </thead>

        <?php
        foreach ($nodes as $node) :
            $this->Nodes->set($node);
            $dateObject = $this->Nodes->field('publish_start'); // Assuming $array is the given array
            $dateWithoutTime = $dateObject->format('Y-m-d');
        ?>

            <tbody>
                <tr>
                    <td style="white-space: nowrap;"><?= $dateWithoutTime ?></td>
                    <td>
                        <div id="node-<?= $this->Nodes->field('id') ?>" class="node node-type-<?= $this->Nodes->field('type') ?>">
                            <h6><?= $this->Html->link($this->Nodes->field('title'), $this->Nodes->field('url')->getUrl(), ['class' => 'node_items']) ?></h6>
                    </td>
                    <td><?php echo $this->Html->link('view', $this->Nodes->field('url')->getUrl(), ['target' => '_blank']) ?></td>
                </tr>
                </tbody>
    <?php endforeach; ?>
</table>

<?= $this->element('pagination', compact('nodes', 'type')) ?>
</div>