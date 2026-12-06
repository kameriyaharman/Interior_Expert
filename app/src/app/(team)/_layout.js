import TabsLayout from '../../components/TabsLayout';

export default function TeamTabs() {
  return (
    <TabsLayout
      app="team"
      tabs={[
        { name: 'today', title: 'Today', icon: '📋' },
        { name: 'measure', title: 'Measure', icon: '📐' },
        { name: 'daily', title: 'Updates', icon: '📷' },
        { name: 'material', title: 'Material', icon: '📦' },
        { name: 'me', title: 'Me', icon: '👤' },
      ]}
    />
  );
}
