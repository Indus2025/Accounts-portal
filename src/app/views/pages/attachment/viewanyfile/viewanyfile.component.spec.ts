import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ViewanyfileComponent } from './viewanyfile.component';

describe('ViewanyfileComponent', () => {
  let component: ViewanyfileComponent;
  let fixture: ComponentFixture<ViewanyfileComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ViewanyfileComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ViewanyfileComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
